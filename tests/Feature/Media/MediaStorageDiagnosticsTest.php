<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Media;

use App\Filament\Media\MediaForm;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToCheckFileExistence;
use League\Flysystem\UnableToWriteFile;
use Tests\TestCase;

class MediaStorageDiagnosticsTest extends TestCase
{
    public function test_check_succeeds_on_working_storage_and_leaves_no_file(): void
    {
        $root = sys_get_temp_dir().'/media-check-'.uniqid();
        config(['filesystems.disks.public' => ['driver' => 'local', 'root' => $root, 'throw' => false, 'report' => false]]);

        $this->artisan('media:check-storage')
            ->expectsOutputToContain('write, read and delete succeeded')
            ->assertSuccessful();

        $this->assertSame([], Storage::build(['driver' => 'local', 'root' => $root])->allFiles());
        File::deleteDirectory($root);
    }

    public function test_check_fails_with_the_endpoint_and_the_underlying_error_when_s3_is_unreachable(): void
    {
        config(['filesystems.disks.public' => [
            'driver' => 's3', 'root' => '', 'key' => 'k', 'secret' => 's', 'region' => 'us-east-1',
            'bucket' => 'media', 'endpoint' => 'http://127.0.0.1:9', 'use_path_style_endpoint' => true,
            'throw' => false, 'report' => false,
        ]]);

        $this->artisan('media:check-storage')
            ->expectsOutputToContain('http://127.0.0.1:9')
            ->expectsOutputToContain('Media storage is not usable')
            ->expectsOutputToContain('cURL error')
            ->assertFailed();
    }

    public function test_storage_failure_in_a_livewire_request_answers_507_for_the_admin_notification(): void
    {
        config(['app.debug' => false]);
        Exceptions::fake();
        Route::post('/_test/storage-failure', fn () => throw UnableToCheckFileExistence::forLocation('media/x.png'));

        $this->postJson('/_test/storage-failure', [], ['X-Livewire' => 'true'])->assertStatus(507);
        $this->postJson('/_test/storage-failure')->assertStatus(500);
        Exceptions::assertReported(UnableToCheckFileExistence::class);
    }

    public function test_an_upload_whose_file_did_not_arrive_fails_instead_of_creating_an_entry(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/1/arrived.png', 'x');

        $arrived = ['disk' => 'public', 'path' => 'media/1/arrived.png'];
        $this->assertSame($arrived, MediaForm::ensureStored($arrived));
        $this->assertNull(MediaForm::ensureStored(null));

        $this->expectException(UnableToWriteFile::class);
        MediaForm::ensureStored(['disk' => 'public', 'path' => 'media/1/rejected.png']);
    }
}
