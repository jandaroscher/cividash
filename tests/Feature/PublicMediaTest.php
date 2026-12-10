<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature;

use Aws\CommandInterface;
use Aws\MockHandler;
use Aws\Result;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uploaded media on the public disk is reachable under /storage/<path> on the app,
 * whatever driver backs the disk. With an object storage that does not allow
 * anonymous reads, the browser cannot load media from the bucket itself.
 */
class PublicMediaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_serves_a_file_from_the_public_disk(): void
    {
        Storage::disk('public')->put('page-blocks/photo.png', 'png-bytes');

        $response = $this->get('/storage/page-blocks/photo.png');

        $response->assertOk();
        $this->assertSame('png-bytes', $response->streamedContent());
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('sandbox', $response->headers->get('Content-Security-Policy'));
        $response->assertCookieMissing(config('session.cookie'));
    }

    public function test_returns_404_for_a_missing_file(): void
    {
        $this->get('/storage/page-blocks/missing.png')->assertNotFound();
    }

    public function test_s3_media_urls_point_to_the_object_key_without_a_filesystem_path(): void
    {
        $disk = Storage::build(array_merge($this->s3PublicDiskConfig(), [
            'url' => 'https://dashboard.example.org/storage',
        ]));

        $this->assertSame('https://dashboard.example.org/storage/tiles/icon.svg', $disk->url('tiles/icon.svg'));
    }

    public function test_s3_uploads_do_not_request_a_public_acl(): void
    {
        $requests = [];
        $handler = new MockHandler;
        $record = function (CommandInterface $command) use (&$requests) {
            $requests[] = $command;

            return new Result([]);
        };
        $handler->append($record, $record, $record, $record);
        $disk = Storage::build(array_merge($this->s3PublicDiskConfig(), ['handler' => $handler]));

        $this->assertTrue($disk->put('tiles/icon.json', '{}', 'public'));
        $this->assertTrue($disk->move('tiles/icon.json', 'tiles/renamed.json'));

        // Buckets with ACLs disabled or public access blocked (the AWS default) reject
        // public-read, so the upload would fail; media is served by the app instead.
        // Moves must not need s3:GetObjectAcl, which such buckets may not grant.
        $writes = array_values(array_filter(
            $requests,
            fn (CommandInterface $command) => in_array($command->getName(), ['PutObject', 'CopyObject', 'GetObjectAcl'], true),
        ));
        $this->assertSame(['PutObject', 'CopyObject'], array_map(fn ($command) => $command->getName(), $writes));
        $this->assertSame('bucket-owner-full-control', $writes[0]['ACL']);
        $this->assertSame('bucket-owner-full-control', $writes[1]['ACL']);
    }

    /** The public disk as configured with PUBLIC_DISK_DRIVER=s3, with dummy credentials. */
    private function s3PublicDiskConfig(): array
    {
        $previous = [$_SERVER['PUBLIC_DISK_DRIVER'] ?? null, $_ENV['PUBLIC_DISK_DRIVER'] ?? null];
        $_SERVER['PUBLIC_DISK_DRIVER'] = $_ENV['PUBLIC_DISK_DRIVER'] = 's3';
        try {
            $config = (require config_path('filesystems.php'))['disks']['public'];
        } finally {
            [$server, $env] = $previous;
            if ($server === null) {
                unset($_SERVER['PUBLIC_DISK_DRIVER']);
            } else {
                $_SERVER['PUBLIC_DISK_DRIVER'] = $server;
            }
            if ($env === null) {
                unset($_ENV['PUBLIC_DISK_DRIVER']);
            } else {
                $_ENV['PUBLIC_DISK_DRIVER'] = $env;
            }
        }

        return array_merge($config, [
            'key' => 'key', 'secret' => 'secret', 'region' => 'us-east-1', 'bucket' => 'media',
        ]);
    }

    public function test_does_not_leave_the_public_disk(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('secret.txt', 'secret');

        // The fake disks are sibling directories, so this would reach the private disk.
        $this->get('/storage/..%2Flocal%2Fsecret.txt')->assertNotFound();
    }

    public function test_does_not_serve_dotfiles_or_malformed_paths(): void
    {
        Storage::disk('public')->put('.env', 'hidden');

        $this->get('/storage/.env')->assertNotFound();
        $this->get('/storage/x.svg%0a')->assertNotFound();
    }
}
