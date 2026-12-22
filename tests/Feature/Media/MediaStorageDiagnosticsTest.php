<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Media;

use App\Filament\Media\CreateMedia;
use App\Filament\Media\ListMedia;
use App\Filament\Pages\EditProfile;
use App\Models\Media;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToCheckFileExistence;
use League\Flysystem\UnableToWriteFile;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MediaStorageDiagnosticsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Filament::setTenant(null);
        parent::tearDown();
    }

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

    public function test_check_explains_a_configuration_no_client_can_be_built_from(): void
    {
        config(['filesystems.disks.public' => [
            'driver' => 's3', 'root' => '', 'key' => 'k', 'secret' => 's', 'region' => '',
            'bucket' => 'media', 'endpoint' => 'http://127.0.0.1:9', 'throw' => false, 'report' => false,
        ]]);

        $this->artisan('media:check-storage')
            ->expectsOutputToContain('Media storage is not usable')
            ->expectsOutputToContain('InvalidArgumentException')
            ->expectsOutputToContain('region')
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

    #[DataProvider('uploadPaths')]
    public function test_a_rejected_file_fails_the_upload_and_submitting_again_stores_every_file(string $component, array $parameters, string $statePath, string $action): void
    {
        $this->signInToAdmin();
        $disk = $this->rejectWrites(number: 2);
        $page = Livewire::test($component, $parameters);
        if ($action === 'curator_multi_upload') {
            $page->mountAction($action);
        }
        $page->set($statePath, [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')]);
        $submit = fn () => $action === 'curator_multi_upload' ? $page->callMountedAction() : $page->callAction($action);

        try {
            $submit();
            $this->fail('The rejected write was not reported.');
        } catch (UnableToWriteFile) {
            $this->assertSame(0, Media::count());
            $this->assertSame([], $disk->allFiles(), 'A stored file without a library entry was left behind.');
        }

        $disk->rejected = null;
        $submit();

        $this->assertSame(2, Media::count());
        $this->assertEqualsCanonicalizing($disk->allFiles(), Media::pluck('path')->all());
        // Livewire recreates a deleted temporary file as an empty one in tests, so look at the content
        foreach ($disk->allFiles() as $path) {
            $this->assertGreaterThan(0, $disk->size($path));
        }
    }

    public static function uploadPaths(): array
    {
        return [
            'library' => [ListMedia::class, [], 'mountedActions.0.data.files', 'curator_multi_upload'],
            'picker' => ['curator-panel', ['settings' => ['acceptedFileTypes' => ['image/png'], 'isMultiple' => true, 'rules' => [], 'statePath' => 'data.media']], 'panelData.files_to_add', 'addFiles'],
        ];
    }

    public function test_a_rejected_svg_fails_the_upload(): void
    {
        $this->signInToAdmin();
        $this->rejectWrites(number: 1);

        $this->expectException(UnableToWriteFile::class);
        Livewire::test(CreateMedia::class)
            ->set('data.file', UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" height="1"/></svg>'))
            ->call('create');
    }

    public function test_a_rejected_avatar_fails_the_upload_and_keeps_the_profile_unchanged(): void
    {
        $this->signInToAdmin();
        $this->rejectWrites(number: 1);

        try {
            Livewire::test(EditProfile::class)
                ->set('profileData.avatar_path', UploadedFile::fake()->image('me.png'))
                ->call('updateProfile');
            $this->fail('The rejected write was not reported.');
        } catch (UnableToWriteFile) {
            $this->assertNull(User::sole()->avatar_path);
        }
    }

    private function signInToAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Filament::setTenant(Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant']));
    }

    /** A public disk that, like S3 with "throw" off, answers false for the given write. */
    private function rejectWrites(int $number): FilesystemAdapter
    {
        $fake = Storage::fake('public');
        $disk = new class($fake->getDriver(), $fake->getAdapter(), $fake->getConfig()) extends FilesystemAdapter
        {
            public ?int $rejected = null;

            private int $writes = 0;

            public function put($path, $contents, $options = [])
            {
                return ++$this->writes === $this->rejected ? false : parent::put($path, $contents, $options);
            }
        };
        $disk->rejected = $number;
        Storage::set('public', $disk);

        return $disk;
    }
}
