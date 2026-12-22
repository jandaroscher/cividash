<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Writes, reads and deletes a test file on the public disk, so an operator sees whether
 * media storage works and, if not, the address it tried and the underlying error.
 */
class MediaCheckStorageCommand extends Command
{
    protected $signature = 'media:check-storage';

    protected $description = 'Check that the public media disk can write, read and delete a file.';

    public function handle(): int
    {
        $config = config('filesystems.disks.public');

        $this->components->twoColumnDetail('Driver', $config['driver']);
        if ($config['driver'] === 's3') {
            // An empty endpoint means AWS itself, which is rarely what a self-hosted setup wants
            $this->components->twoColumnDetail('Endpoint', $config['endpoint'] ?: '(none, AWS S3)');
            $this->components->twoColumnDetail('Bucket', (string) $config['bucket']);
        } else {
            $this->components->twoColumnDetail('Root', $config['root']);
        }

        $disk = null;
        $path = '.media-check-'.Str::random(12);

        try {
            // The configured disk swallows errors (throw => false); this check needs them
            $disk = Storage::build([...$config, 'throw' => true, 'report' => false]);
            $disk->put($path, 'ok');
            $read = $disk->get($path);
            $disk->delete($path);
        } catch (Throwable $e) {
            $this->components->error('Media storage is not usable.');
            for ($cause = $e; $cause; $cause = $cause->getPrevious()) {
                $this->line('  '.get_class($cause).': '.$cause->getMessage());
            }

            return self::FAILURE;
        } finally {
            // A check that failed after writing must not leave its file behind
            rescue(fn () => $disk?->delete($path), report: false);
        }

        if ($read !== 'ok') {
            $this->components->error('Media storage returned different content than was written.');

            return self::FAILURE;
        }

        $this->components->info('Media storage works: write, read and delete succeeded.');

        return self::SUCCESS;
    }
}
