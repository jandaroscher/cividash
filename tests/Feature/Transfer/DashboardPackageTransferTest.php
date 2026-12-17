<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Transfer;

use App\Models\Category;
use App\Models\CategoryGroup;
use App\Models\Media;
use App\Models\MetricDefinition;
use App\Models\MetricValue;
use App\Models\Navigation;
use App\Models\Page;
use App\Models\Tenant;
use App\Models\Tile;
use App\Models\TimePeriod;
use App\Services\Transfer\DashboardPackageExporter;
use App\Services\Transfer\DashboardPackageImporter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class DashboardPackageTransferTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $source;

    private Tenant $target;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->source = Tenant::where('slug', 'default')->firstOrFail();
        $this->target = Tenant::factory()->create(['slug' => 'demo-city']);
    }

    public function test_a_package_moves_the_whole_dashboard_content_into_another_dashboard(): void
    {
        $this->seedSourceDashboard();
        $this->seedStaleTargetContent();

        $report = app(DashboardPackageImporter::class)->import($this->target, $this->export(), dryRun: false);

        $this->assertSame([], $report->errors);
        $this->assertSame($this->snapshot($this->source), $this->snapshot($this->target));

        // Old content of the target is gone, its library file too.
        $this->assertFalse(Tile::withoutGlobalScopes()->where('tenant_id', $this->target->id)->whereTranslation('slug', 'de', 'veraltet')->exists());
        Storage::disk('public')->assertMissing("media/{$this->target->id}/old.png");

        // Media is copied into the target's own folder and content points at the copy.
        $copy = Media::withoutGlobalScopes()->where('tenant_id', $this->target->id)->where('name', 'like', '%report')->sole();
        $this->assertStringStartsWith("media/{$this->target->id}/", $copy->path);
        Storage::disk('public')->assertExists($copy->path);
        $this->assertSame('%PDF-1.4 report', Storage::disk('public')->get($copy->path));
        $page = Page::withoutGlobalScopes()->where('tenant_id', $this->target->id)->whereTranslation('slug', 'de', 'download')->sole();
        $this->assertSame($copy->id, $page->getTranslation('blocks', 'de')[0]['data']['file']);
        $tile = Tile::withoutGlobalScopes()->where('tenant_id', $this->target->id)->whereTranslation('slug', 'de', 'mobilitaet')->sole();
        $this->assertMatchesRegularExpression('#^media/'.$this->target->id.'/[a-z0-9]{8}-'.preg_quote(basename($this->sourceIconPath())).'$#', $tile->icon);
        Storage::disk('public')->assertExists($tile->icon);

        // Settings that point at a category group follow the group.
        $group = CategoryGroup::withoutGlobalScopes()->where('tenant_id', $this->target->id)->where('key', 'fields')->sole();
        $this->assertSame($group->id, $this->setting($this->target, 'branding', 'tile_color_source_group_id'));
    }

    public function test_credentials_tracking_and_operational_switches_stay_with_the_target(): void
    {
        $this->seedSourceDashboard();
        $this->putSetting($this->source, 'integration', 'oauth_client_secret', 'source-secret');
        $this->putSetting($this->source, 'tracking', 'matomo_site_id', '7');
        $this->putSetting($this->source, 'general', 'search_indexing', false);
        $this->putSetting($this->target, 'general', 'search_indexing', true);

        $package = $this->export();
        app(DashboardPackageImporter::class)->import($this->target, $package, dryRun: false);

        $this->assertStringNotContainsString('source-secret', $this->packageContent($package));
        $this->assertNull($this->setting($this->target, 'integration', 'oauth_client_secret'));
        $this->assertNull($this->setting($this->target, 'tracking', 'matomo_site_id'));
        $this->assertTrue($this->setting($this->target, 'general', 'search_indexing'));
        $this->assertSame('Quelle', $this->setting($this->target, 'general', 'site_name'));
    }

    public function test_a_dry_run_reports_the_changes_and_writes_nothing(): void
    {
        $this->seedSourceDashboard();
        $this->seedStaleTargetContent();
        $before = $this->snapshot($this->target);
        $files = Storage::disk('public')->allFiles();

        $report = app(DashboardPackageImporter::class)->import($this->target, $this->export(), dryRun: true);

        $this->assertSame([], $report->errors);
        $this->assertSame(['deleted' => 1, 'created' => 2], $report->counts['tiles']);
        $this->assertSame(['deleted' => 1, 'created' => 1], $report->counts['curator']);
        $this->assertSame($before, $this->snapshot($this->target));
        $this->assertSame($files, Storage::disk('public')->allFiles());
    }

    public function test_importing_the_same_package_twice_gives_the_same_content(): void
    {
        $this->seedSourceDashboard();
        $package = $this->export();

        app(DashboardPackageImporter::class)->import($this->target, $package, dryRun: false);
        app(DashboardPackageImporter::class)->import($this->target, $package, dryRun: false);

        $this->assertSame($this->snapshot($this->source), $this->snapshot($this->target));
        $this->assertCount(2, Storage::disk('public')->files("media/{$this->target->id}"));
    }

    public function test_navigation_items_and_card_grids_point_at_the_copied_pages_and_tiles(): void
    {
        $this->seedSourceDashboard();
        $page = Page::withoutGlobalScopes()->where('tenant_id', $this->source->id)->whereTranslation('slug', 'de', 'archiv')->sole();
        $tile = Tile::withoutGlobalScopes()->where('tenant_id', $this->source->id)->whereTranslation('slug', 'de', 'energie')->sole();
        Navigation::withoutGlobalScopes()->create(['tenant_id' => $this->source->id, 'navigation_items' => ['de' => [
            ['type' => 'page', 'page_id' => (string) $page->id, 'children' => [['type' => 'page', 'page_id' => $page->id]]],
        ]]]);
        Page::factory()->create(['tenant_id' => $this->source->id, 'title' => ['de' => 'Start'], 'slug' => ['de' => 'start'], 'layout' => 'subpage',
            'blocks' => ['de' => [['type' => 'card-grid', 'data' => ['tiles' => [(string) $tile->id]]]]]]);

        app(DashboardPackageImporter::class)->import($this->target, $this->export(), dryRun: false);

        $newPage = Page::withoutGlobalScopes()->where('tenant_id', $this->target->id)->whereTranslation('slug', 'de', 'archiv')->sole();
        $newTile = Tile::withoutGlobalScopes()->where('tenant_id', $this->target->id)->whereTranslation('slug', 'de', 'energie')->sole();
        $items = Navigation::withoutGlobalScopes()->where('tenant_id', $this->target->id)->sole()->getTranslation('navigation_items', 'de');
        $this->assertSame($newPage->id, $items[0]['page_id']);
        $this->assertSame($newPage->id, $items[0]['children'][0]['page_id']);
        $start = Page::withoutGlobalScopes()->where('tenant_id', $this->target->id)->whereTranslation('slug', 'de', 'start')->sole();
        $this->assertSame([$newTile->id], $start->getTranslation('blocks', 'de')[0]['data']['tiles']);
    }

    public function test_logo_font_and_hero_files_travel_with_the_package_and_foreign_paths_are_cleared(): void
    {
        $this->seedSourceDashboard();
        $logo = $this->media($this->source, "media/{$this->source->id}/logo.png", 'image/png');
        Storage::disk('public')->put($logo->path, 'png');
        Storage::disk('public')->put('fonts/brand.woff2', 'font');
        Storage::disk('public')->put('hero/start.jpg', 'jpg');
        Storage::disk('public')->put('.env.backup', 'secret');
        $this->putSetting($this->source, 'branding', 'logo_url', $logo->id);
        $this->putSetting($this->source, 'branding', 'font_faces', [['family' => 'Brand', 'src' => 'fonts/brand.woff2']]);
        $this->putSetting($this->source, 'content', 'hero_content', ['image' => 'hero/start.jpg']);
        $this->putSetting($this->source, 'branding', 'typography_custom_font_file', '../.env.backup');

        $package = $this->export();
        $this->assertStringNotContainsString('secret', file_get_contents($package));
        app(DashboardPackageImporter::class)->import($this->target, $package, dryRun: false);

        $newLogo = Media::withoutGlobalScopes()->where('tenant_id', $this->target->id)->where('name', 'logo')->sole();
        $this->assertSame($newLogo->id, $this->setting($this->target, 'branding', 'logo_url'));
        $font = $this->setting($this->target, 'branding', 'font_faces')[0]['src'];
        $hero = $this->setting($this->target, 'content', 'hero_content')['image'];
        $this->assertStringStartsWith("media/{$this->target->id}/", $font);
        $this->assertSame('font', Storage::disk('public')->get($font));
        $this->assertSame('jpg', Storage::disk('public')->get($hero));
        $this->assertNull($this->setting($this->target, 'branding', 'typography_custom_font_file'));
    }

    public function test_a_file_the_library_copied_travels_once_and_content_points_at_the_copy(): void
    {
        $this->seedSourceDashboard();
        // Seeded content keeps the original path; the library holds a copy of the same file.
        Storage::disk('public')->put('seeds/tiles/green.png', 'green-png');
        $copy = $this->media($this->source, "media/{$this->source->id}/abcd1234-green.png", 'image/png');
        Storage::disk('public')->put($copy->path, 'green-png');
        $copy->forceFill(['source_path' => 'seeds/tiles/green.png'])->saveQuietly();
        Tile::factory()->forTenant($this->source)->create(['title' => ['de' => 'Klima'], 'slug' => ['de' => 'klima'],
            'background_blocks' => ['de' => [['type' => 'text-image', 'props' => ['heading' => 'Hintergrund', 'image' => '/storage/seeds/tiles/green.png']]]]]);
        $this->putSetting($this->source, 'content', 'hero_content', ['image' => 'seeds/tiles/green.png']);

        $package = $this->export();
        $zip = new ZipArchive;
        $zip->open($package);
        $this->assertFalse($zip->locateName('files/seeds/tiles/green.png'));
        $this->assertNotFalse($zip->locateName("media/{$copy->path}"));
        $zip->close();

        $report = app(DashboardPackageImporter::class)->import($this->target, $package, dryRun: false);

        $this->assertSame([], $report->errors);
        $tile = Tile::withoutGlobalScopes()->where('tenant_id', $this->target->id)->whereTranslation('slug', 'de', 'klima')->sole();
        $image = $tile->getTranslation('background_blocks', 'de')[0]['props']['image'];
        $newCopy = Media::withoutGlobalScopes()->where('tenant_id', $this->target->id)->where('name', 'like', '%green')->sole();
        $this->assertSame($newCopy->path, $image);
        $this->assertSame('green-png', Storage::disk('public')->get($image));
        $this->assertSame($newCopy->path, $this->setting($this->target, 'content', 'hero_content')['image']);
    }

    public function test_a_library_copy_that_differs_from_its_source_leaves_the_reference_on_the_source(): void
    {
        $this->seedSourceDashboard();
        Storage::disk('public')->put('seeds/tiles/green.png', 'green-png');
        $copy = $this->media($this->source, "media/{$this->source->id}/abcd1234-green.png", 'image/png');
        Storage::disk('public')->put($copy->path, 'replaced-png');
        $copy->forceFill(['source_path' => 'seeds/tiles/green.png'])->saveQuietly();
        Tile::factory()->forTenant($this->source)->create(['title' => ['de' => 'Klima'], 'slug' => ['de' => 'klima'],
            'background_blocks' => ['de' => [['type' => 'text-image', 'props' => ['image' => 'seeds/tiles/green.png']]]]]);

        $package = $this->export();
        $zip = new ZipArchive;
        $zip->open($package);
        $this->assertNotFalse($zip->locateName('files/seeds/tiles/green.png'));
        $zip->close();
        app(DashboardPackageImporter::class)->import($this->target, $package, dryRun: false);

        $tile = Tile::withoutGlobalScopes()->where('tenant_id', $this->target->id)->whereTranslation('slug', 'de', 'klima')->sole();
        $this->assertSame('green-png', Storage::disk('public')->get($tile->getTranslation('background_blocks', 'de')[0]['props']['image']));
    }

    public function test_a_package_with_a_file_outside_the_allowed_types_is_refused(): void
    {
        $this->seedSourceDashboard();
        $package = $this->export();
        $zip = new ZipArchive;
        $zip->open($package);
        $content = json_decode($zip->getFromName('content.json'), true);
        $content['files'][] = '../../public/index.php';
        $content['files'][] = 'shell.php';
        $zip->addFromString('files/shell.php', '<?php');
        $zip->addFromString('content.json', json_encode($content));
        $zip->close();

        $report = app(DashboardPackageImporter::class)->import($this->target, $package, dryRun: false);

        $this->assertCount(2, $report->errors);
        $this->assertSame(0, Tile::withoutGlobalScopes()->where('tenant_id', $this->target->id)->count());
    }

    public function test_other_dashboards_are_not_touched(): void
    {
        $this->seedSourceDashboard();
        $other = Tenant::factory()->create(['slug' => 'third']);
        Tile::factory()->forTenant($other)->create(['title' => ['de' => 'Bleibt'], 'slug' => ['de' => 'bleibt']]);
        Storage::disk('public')->put("media/{$other->id}/keep.png", 'keep');
        $this->media($other, "media/{$other->id}/keep.png", 'image/png');
        $before = $this->snapshot($other);

        app(DashboardPackageImporter::class)->import($this->target, $this->export(), dryRun: false);
        app(DashboardPackageImporter::class)->import($this->target, $this->export(), dryRun: false);

        $this->assertSame($before, $this->snapshot($other));
        Storage::disk('public')->assertExists("media/{$other->id}/keep.png");
        Storage::disk('public')->assertExists($this->sourceFilePath());
        Storage::disk('public')->assertExists($this->sourceIconPath());
    }

    public function test_a_file_that_cannot_be_written_leaves_the_old_content_and_its_files_in_place(): void
    {
        $this->seedSourceDashboard();
        $this->seedStaleTargetContent();
        $before = $this->snapshot($this->target);
        $package = $this->export();
        $fake = Storage::disk('public');
        // A full disk: the second file of the package does not get written.
        Storage::set('public', new class($fake->getDriver(), $fake->getAdapter(), $fake->getConfig()) extends FilesystemAdapter
        {
            public function put($path, $contents, $options = [])
            {
                return str_ends_with($path, '.svg') ? false : parent::put($path, $contents, $options);
            }
        });

        try {
            app(DashboardPackageImporter::class)->import($this->target, $package, dryRun: false);
            $this->fail('The import should stop.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('bus.svg', $e->getMessage());
        }

        $this->assertSame($before, $this->snapshot($this->target));
        $this->assertSame(["media/{$this->target->id}/old.png"], Storage::disk('public')->files("media/{$this->target->id}"));
    }

    public function test_external_font_and_image_urls_stay_and_builder_hero_images_are_copied(): void
    {
        $this->seedSourceDashboard();
        Storage::disk('public')->put('hero/start.jpg', 'jpg');
        $this->putSetting($this->source, 'branding', 'font_faces', [['family' => 'Cdn', 'src' => 'https://fonts.example.org/cdn.woff2']]);
        $this->putSetting($this->source, 'content', 'hero_content', [
            ['type' => 'image', 'data' => ['url' => 'hero/start.jpg', 'alt' => 'Altstadt']],
            ['type' => 'image', 'data' => ['url' => 'https://cdn.example.org/bild.jpg', 'alt' => 'Extern']],
        ]);

        app(DashboardPackageImporter::class)->import($this->target, $this->export(), dryRun: false);

        $this->assertSame('https://fonts.example.org/cdn.woff2', $this->setting($this->target, 'branding', 'font_faces')[0]['src']);
        $hero = $this->setting($this->target, 'content', 'hero_content');
        $this->assertSame('jpg', Storage::disk('public')->get($hero[0]['data']['url']));
        $this->assertSame('Altstadt', $hero[0]['data']['alt']);
        $this->assertSame('https://cdn.example.org/bild.jpg', $hero[1]['data']['url']);
    }

    public function test_file_names_keep_their_name_when_a_dashboard_is_moved_on(): void
    {
        $this->seedSourceDashboard();
        $third = Tenant::factory()->create(['slug' => 'third']);

        app(DashboardPackageImporter::class)->import($this->target, $this->export(), dryRun: false);
        $second = app(DashboardPackageExporter::class)->export($this->target);
        app(DashboardPackageImporter::class)->import($third, $second, dryRun: false);

        $copy = Media::withoutGlobalScopes()->where('tenant_id', $third->id)->sole();
        $this->assertMatchesRegularExpression('#^media/'.$third->id.'/[a-z0-9]{8}-[a-z0-9]{8}-abcd1234-report\.pdf$#', $copy->path);
        $this->assertLessThanOrEqual(255, strlen($copy->path));
    }

    public function test_a_package_from_another_version_is_imported_with_a_warning(): void
    {
        $this->seedSourceDashboard();
        $package = $this->export();
        $zip = new ZipArchive;
        $zip->open($package);
        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $manifest['schema'] = '2020_01_01_000000_older';
        $zip->addFromString('manifest.json', json_encode($manifest));
        $zip->close();

        $report = app(DashboardPackageImporter::class)->import($this->target, $package, dryRun: true);

        $this->assertSame([], $report->errors);
        $this->assertSame([__('filament.pages.dashboard_transfer.warnings.other_version')], $report->warnings);
    }

    public function test_a_collision_with_another_dashboard_is_reported_and_changes_nothing(): void
    {
        $this->seedSourceDashboard();
        $this->seedStaleTargetContent();
        DB::table('handlungsdimensionen')->insert(['tenant_id' => $this->source->id, 'key' => 'oekologie', 'title' => json_encode(['de' => 'Ökologie']), 'position' => 1]);
        $before = $this->snapshot($this->target);
        $files = Storage::disk('public')->allFiles();

        $report = app(DashboardPackageImporter::class)->import($this->target, $this->export(), dryRun: false);

        $this->assertCount(1, $report->errors);
        $this->assertStringContainsString('handlungsdimensionen', $report->errors[0]);
        $this->assertSame($before, $this->snapshot($this->target));
        $this->assertSame($files, Storage::disk('public')->allFiles());
    }

    public function test_settings_the_source_inherits_arrive_as_the_values_it_shows(): void
    {
        $this->seedSourceDashboard();
        $this->putSetting(Tenant::make()->forceFill(['id' => 0]), 'general', 'site_description', 'Globaler Text der Quelle');

        $package = $this->export();
        DB::table('settings')->where(['tenant_id' => 0, 'group' => 'general', 'name' => 'site_description'])->update(['payload' => json_encode('Anderer globaler Text')]);
        app(DashboardPackageImporter::class)->import($this->target, $package, dryRun: false);

        $this->assertSame('Globaler Text der Quelle', $this->setting($this->target, 'general', 'site_description'));
    }

    public function test_the_import_command_fails_when_nobody_can_confirm(): void
    {
        $this->seedSourceDashboard();
        $path = $this->export();

        $this->assertSame(1, Artisan::call('dashboard:import', ['tenant' => 'demo-city', 'file' => $path, '--no-interaction' => true]));
        $this->assertSame(0, Tile::withoutGlobalScopes()->where('tenant_id', $this->target->id)->count());
    }

    public function test_values_the_target_inherits_anyway_are_not_pinned_to_it(): void
    {
        $this->seedSourceDashboard();
        $global = Tenant::make()->forceFill(['id' => 0]);
        $this->putSetting($global, 'general', 'site_description', 'Gemeinsamer Text');

        app(DashboardPackageImporter::class)->import($this->target, $this->export(), dryRun: false);

        $this->assertNull($this->setting($this->target, 'general', 'site_description'));
        $this->assertSame('Quelle', $this->setting($this->target, 'general', 'site_name'));
    }

    public function test_a_file_that_is_not_a_dashboard_package_is_refused(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'pkg');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('theme.json', '{}');
        $zip->close();

        $this->expectException(RuntimeException::class);
        app(DashboardPackageImporter::class)->import($this->target, $path, dryRun: true);
    }

    public function test_a_package_whose_media_file_is_missing_is_refused_before_anything_changes(): void
    {
        $this->seedSourceDashboard();
        $this->seedStaleTargetContent();
        $before = $this->snapshot($this->target);
        $package = $this->export();
        $zip = new ZipArchive;
        $zip->open($package);
        $zip->deleteName('media/'.$this->sourceFilePath());
        $zip->close();

        $report = app(DashboardPackageImporter::class)->import($this->target, $package, dryRun: false);

        $this->assertNotSame([], $report->errors);
        $this->assertSame($before, $this->snapshot($this->target));
    }

    public function test_the_artisan_commands_export_and_import_a_dashboard(): void
    {
        $this->seedSourceDashboard();
        $path = sys_get_temp_dir().'/dashboard-'.uniqid().'.zip';

        $this->artisan('dashboard:export', ['tenant' => 'default', '--output' => $path])->assertSuccessful();
        $this->artisan('dashboard:import', ['tenant' => 'demo-city', 'file' => $path, '--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, Tile::withoutGlobalScopes()->where('tenant_id', $this->target->id)->count());

        $this->artisan('dashboard:import', ['tenant' => 'demo-city', 'file' => $path, '--force' => true])->assertSuccessful();
        $this->assertSame($this->snapshot($this->source), $this->snapshot($this->target));
    }

    private function export(): string
    {
        return app(DashboardPackageExporter::class)->export($this->source);
    }

    private function sourceFilePath(): string
    {
        return "media/{$this->source->id}/abcd1234-report.pdf";
    }

    private function sourceIconPath(): string
    {
        return "media/{$this->source->id}/efgh5678-bus.svg";
    }

    private function seedSourceDashboard(): void
    {
        Storage::disk('public')->put($this->sourceFilePath(), '%PDF-1.4 report');
        // An icon kept as a plain path, as older content and the admin API store it.
        Storage::disk('public')->put($this->sourceIconPath(), '<svg/>');
        $pdf = $this->media($this->source, $this->sourceFilePath(), 'application/pdf');

        $fields = CategoryGroup::factory()->create(['tenant_id' => $this->source->id, 'key' => 'fields', 'title' => ['de' => 'Handlungsfelder', 'en' => 'Fields']]);
        $energy = Category::factory()->create(['tenant_id' => $this->source->id, 'category_group_id' => $fields->id, 'key' => 'energie', 'slug' => ['de' => 'Energie', 'en' => 'Energy']]);

        $mobility = Tile::factory()->forTenant($this->source)->create([
            'title' => ['de' => 'Mobilität', 'en' => 'Mobility'],
            'slug' => ['de' => 'mobilitaet', 'en' => 'mobility'],
            'icon' => $this->sourceIconPath(),
            'background_blocks' => ['de' => [['type' => 'text-image', 'props' => ['heading' => 'Hintergrund', 'text' => 'Rad und Bus']]]],
        ]);
        $mobility->categories()->attach($energy->id);
        Tile::factory()->forTenant($this->source)->create(['title' => ['de' => 'Energie'], 'slug' => ['de' => 'energie'], 'time_granularity' => 'quarter']);

        $md = MetricDefinition::factory()->forTile($mobility)->create(['metric_key' => 'co2', 'label' => ['de' => 'CO2'], 'unit' => ['de' => 't']]);
        $tp = TimePeriod::factory()->forTile($mobility)->year(2024)->create();
        MetricValue::factory()->forDefinition($md)->forTimePeriod($tp)->create(['value' => 42.5]);

        $parent = Page::factory()->create(['tenant_id' => $this->source->id, 'title' => ['de' => 'Download'], 'slug' => ['de' => 'download'], 'layout' => 'subpage',
            'blocks' => ['de' => [['type' => 'download', 'data' => ['file' => $pdf->id, 'title' => 'Bericht']]]]]);
        Page::factory()->create(['tenant_id' => $this->source->id, 'title' => ['de' => 'Archiv'], 'slug' => ['de' => 'archiv'], 'layout' => 'subpage', 'parent_id' => $parent->id]);

        $this->putSetting($this->source, 'general', 'site_name', 'Quelle');
        $this->putSetting($this->source, 'branding', 'tile_color_source_group_id', $fields->id);
    }

    private function seedStaleTargetContent(): void
    {
        Storage::disk('public')->put("media/{$this->target->id}/old.png", 'old');
        $this->media($this->target, "media/{$this->target->id}/old.png", 'image/png');
        Tile::factory()->forTenant($this->target)->create(['title' => ['de' => 'Veraltet'], 'slug' => ['de' => 'veraltet']]);
    }

    private function media(Tenant $tenant, string $path, string $type): Media
    {
        $media = new Media;
        $media->forceFill([
            'tenant_id' => $tenant->id, 'disk' => 'public', 'directory' => dirname($path), 'visibility' => 'public',
            'name' => pathinfo($path, PATHINFO_FILENAME), 'path' => $path, 'ext' => pathinfo($path, PATHINFO_EXTENSION),
            'type' => $type, 'size' => 15, 'alt' => ['de' => 'Bericht'],
        ])->saveQuietly();

        return $media;
    }

    private function putSetting(Tenant $tenant, string $group, string $name, mixed $value): void
    {
        DB::table('settings')->updateOrInsert(
            ['group' => $group, 'name' => $name, 'tenant_id' => $tenant->id],
            ['payload' => json_encode($value), 'locked' => false],
        );
    }

    private function setting(Tenant $tenant, string $group, string $name): mixed
    {
        $payload = DB::table('settings')->where(['group' => $group, 'name' => $name, 'tenant_id' => $tenant->id])->value('payload');

        return $payload === null ? null : json_decode($payload, true);
    }

    private function packageContent(string $package): string
    {
        $zip = new ZipArchive;
        $zip->open($package);

        return (string) $zip->getFromName('content.json');
    }

    /** Dashboard content with ids replaced by natural keys, so two dashboards can be compared. */
    private function snapshot(Tenant $tenant): array
    {
        $scoped = fn (string $model) => $model::withoutGlobalScopes()->where('tenant_id', $tenant->id);
        $tiles = $scoped(Tile::class)->with(['categories' => fn ($q) => $q->withoutGlobalScopes()])->get()->keyBy('id');
        $pages = $scoped(Page::class)->get()->keyBy('id');

        return [
            'groups' => $scoped(CategoryGroup::class)->orderBy('key')->get()->map(fn ($g) => [$g->key, $g->getTranslations('title')])->all(),
            'categories' => $scoped(Category::class)->orderBy('key')->get()->map(fn ($c) => [$c->key, $c->getTranslations('slug')])->all(),
            'tiles' => $tiles->map(fn ($t) => [
                $t->getTranslations('slug'), $t->getTranslations('title'), $t->time_granularity, $t->getTranslations('background_blocks'),
                $t->categories->pluck('key')->all(), $t->icon === null ? null : Str::afterLast($t->icon, '-'),
            ])->sortBy(fn ($t) => $t[0]['de'])->values()->all(),
            'metrics' => $scoped(MetricDefinition::class)->orderBy('metric_key')->get()->map(fn ($m) => [$m->metric_key, $m->getTranslations('label')])->all(),
            'values' => $scoped(MetricValue::class)->with(['timePeriod' => fn ($q) => $q->withoutGlobalScopes()])->get()->map(fn ($v) => [$v->timePeriod->period_key, (float) $v->value])->all(),
            'pages' => $pages->map(fn ($p) => [
                $p->getTranslations('slug'), $p->layout, $p->parent_id === null ? null : $pages[$p->parent_id]->getTranslation('slug', 'de'),
                collect($p->getTranslation('blocks', 'de', false) ?: [])->map(fn ($b) => $b['type'])->all(),
            ])->sortBy(fn ($p) => $p[0]['de'])->values()->all(),
            'media' => $scoped(Media::class)->get()->map(fn ($m) => [$m->name, $m->type, $m->getTranslations('alt')])->sortBy(0)->values()->all(),
            'site_name' => $this->setting($tenant, 'general', 'site_name'),
        ];
    }
}
