<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Models\Page;
use App\Models\Tenant;
use App\Services\Media\MediaLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Texts of library items per language, and how blocks fall back to them. */
class MediaTranslationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->tenant = Tenant::where('slug', 'default')->firstOrFail();
    }

    /** @param  array<string, string>  $alt */
    private function media(array $alt): Media
    {
        $path = 'uploads/lake-'.uniqid().'.png';
        Storage::disk('public')->put($path, UploadedFile::fake()->image('lake.png')->getContent());
        $media = app(MediaLibrary::class)->adopt($path, $this->tenant->id);
        $media->setTranslations('alt', $alt)->saveQuietly();

        return $media;
    }

    private function alt(Media $media, string $locale, ?string $own = null): ?string
    {
        return app(MediaLibrary::class)->resolveData(['image' => $media->id, 'image_alt' => $own], $locale)['image_alt'];
    }

    public function test_a_block_text_wins_in_every_language(): void
    {
        $media = $this->media(['de' => 'Ein See', 'en' => 'A lake']);

        $this->assertSame('Eigener Text', $this->alt($media, 'de', 'Eigener Text'));
        $this->assertSame('Own text', $this->alt($media, 'en', 'Own text'));
    }

    public function test_an_empty_block_text_takes_the_library_text_of_the_same_language(): void
    {
        $media = $this->media(['de' => 'Ein See', 'en' => 'A lake']);

        $this->assertSame('Ein See', $this->alt($media, 'de'));
        $this->assertSame('A lake', $this->alt($media, 'en'));
    }

    public function test_without_a_library_text_in_that_language_the_default_language_is_used(): void
    {
        $this->assertSame('Ein See', $this->alt($this->media(['de' => 'Ein See']), 'en'));
        $this->assertNull($this->alt($this->media(['en' => 'A lake']), 'de'), 'English never stands in for the default language');
    }

    public function test_a_blank_library_text_falls_back_to_the_default_language_and_zero_counts_as_text(): void
    {
        $this->assertSame('Ein See', $this->alt($this->media(['de' => 'Ein See', 'en' => '   ']), 'en'));
        $this->assertSame('0', $this->alt($this->media(['de' => 'Ein See', 'en' => '0']), 'en'));
    }

    public function test_an_english_page_shows_the_german_library_alt_text_until_an_english_one_exists(): void
    {
        $media = $this->media(['de' => 'Ein See']);
        $page = Page::factory()->forTenant($this->tenant)->create([
            'is_public' => true,
            'blocks' => ['de' => [['type' => 'text-image', 'data' => ['heading' => 'Am See', 'image' => $media->id]]], 'en' => [['type' => 'text-image', 'data' => ['heading' => 'At the lake', 'image' => $media->id]]]],
        ]);

        $this->getJson("/api/v1/content/pages/{$page->id}?locale=en")->assertJsonPath('blocks.0.props.image_alt', 'Ein See');

        // Saving the library item clears the cached page responses that show its texts
        $media->setTranslation('alt', 'en', 'A lake')->save();
        $this->app->forgetScopedInstances(); // each real request starts with a fresh media lookup

        $this->getJson("/api/v1/content/pages/{$page->id}?locale=en")->assertJsonPath('blocks.0.props.image_alt', 'A lake');
        $this->getJson("/api/v1/content/pages/{$page->id}?locale=de")->assertJsonPath('blocks.0.props.image_alt', 'Ein See');
        $this->getJson("/api/v1/content/pages/{$page->id}")
            ->assertJsonPath('de.blocks.0.props.image_alt', 'Ein See')
            ->assertJsonPath('en.blocks.0.props.image_alt', 'A lake');
    }

    public function test_the_copyright_falls_back_to_the_default_language_like_alt_text(): void
    {
        $media = $this->media(['de' => 'Ein See']);
        $media->setTranslations('copyright', ['de' => 'Stadtwerke', 'en' => 'Public utilities'])->saveQuietly();
        $copyright = fn (string $locale) => app(MediaLibrary::class)->resolveData(['image' => $media->id], $locale)['image_copyright'];

        $this->assertSame('Stadtwerke', $copyright('de'));
        $this->assertSame('Public utilities', $copyright('en'));

        $media->setTranslations('copyright', ['de' => 'Stadtwerke', 'en' => ''])->saveQuietly();
        $this->app->forgetScopedInstances();
        $this->assertSame('Stadtwerke', $copyright('en'));
    }

    public function test_the_package_reads_copyright_caption_and_description_as_strings_of_the_default_language(): void
    {
        $media = $this->media(['de' => 'Ein See']);
        foreach (['copyright', 'caption', 'description'] as $field) {
            $media->setTranslations($field, ['de' => "{$field} de", 'en' => "{$field} en"]);
        }
        $media->saveQuietly();

        $array = $media->fresh()->toArray();
        $this->assertSame(['copyright de', 'caption de', 'description de'], [$array['copyright'], $array['caption'], $array['description']]);
    }

    public function test_the_migration_moves_existing_copyright_caption_and_description_into_the_default_language_and_back(): void
    {
        $migration = require database_path('migrations/2026_12_10_100000_translate_media_copyright_caption_and_description.php');
        $migration->down(); // back to the schema the legacy texts were written to
        $long = str_repeat('Uferweg am Abend. ', 40);
        $id = DB::table('curator')->insertGetId([
            'tenant_id' => $this->tenant->id, 'disk' => 'public', 'name' => 'lake', 'path' => 'media/1/lake.png', 'type' => 'image/png', 'ext' => 'png',
            'copyright' => '© Stadtwerke', 'caption' => 'Am Ufer', 'description' => $long,
        ]);
        $empty = DB::table('curator')->insertGetId([
            'tenant_id' => $this->tenant->id, 'disk' => 'public', 'name' => 'pier', 'path' => 'media/1/pier.png', 'type' => 'image/png', 'ext' => 'png',
            'copyright' => '', 'caption' => '{"subject":"Pier"}',
        ]);
        $row = fn (int $id) => DB::table('curator')->find($id);

        $migration->up();
        $migration->up();
        $this->assertSame(['de' => '© Stadtwerke'], json_decode($row($id)->copyright, true));
        $this->assertSame(['de' => 'Am Ufer'], json_decode($row($id)->caption, true));
        $this->assertSame(['de' => $long], json_decode($row($id)->description, true));
        $this->assertNull($row($empty)->copyright);
        $this->assertSame(['de' => '{"subject":"Pier"}'], json_decode($row($empty)->caption, true));
        $this->assertNull($row($empty)->description);
        $this->assertSame('Am Ufer', Media::withoutGlobalScopes()->find($id)->caption);

        $migration->down();
        $this->assertSame('© Stadtwerke', $row($id)->copyright);
        $this->assertSame('Am Ufer', $row($id)->caption);
        $this->assertSame($long, $row($id)->description, 'a long description is not cut');

        $migration->up();
    }

    public function test_the_migration_converts_a_description_that_nearly_fills_a_text_column(): void
    {
        $migration = require database_path('migrations/2026_12_10_100000_translate_media_copyright_caption_and_description.php');
        $migration->down();
        // 64,000 bytes fit a MySQL TEXT column, but JSON escaping of quotes and newlines makes it larger
        $description = str_repeat("\"Quote\"\n", 8000);
        $id = DB::table('curator')->insertGetId([
            'tenant_id' => $this->tenant->id, 'disk' => 'public', 'name' => 'lake', 'path' => 'media/1/lake.png', 'type' => 'image/png', 'ext' => 'png',
            'description' => $description,
        ]);

        $migration->up();
        $this->assertSame(['de' => $description], json_decode(DB::table('curator')->find($id)->description, true));

        $migration->down();
        $this->assertSame($description, DB::table('curator')->find($id)->description);

        $migration->up();
    }

    public function test_rolling_back_takes_another_language_when_the_default_language_text_is_empty(): void
    {
        $migration = require database_path('migrations/2026_12_10_100000_translate_media_copyright_caption_and_description.php');
        $id = DB::table('curator')->insertGetId([
            'tenant_id' => $this->tenant->id, 'disk' => 'public', 'name' => 'lake', 'path' => 'media/1/lake.png', 'type' => 'image/png', 'ext' => 'png',
            'copyright' => json_encode(['de' => '', 'en' => 'Public utilities']), 'caption' => json_encode(['de' => 'Am Ufer', 'en' => 'At the shore']),
        ]);

        $migration->down();

        $this->assertSame('Public utilities', DB::table('curator')->find($id)->copyright);
        $this->assertSame('Am Ufer', DB::table('curator')->find($id)->caption);
        $migration->up();
    }

    public function test_the_migration_moves_existing_texts_into_the_default_language_and_back(): void
    {
        $later = require database_path('migrations/2026_12_10_100000_translate_media_copyright_caption_and_description.php');
        $later->down();
        $migration = require database_path('migrations/2026_11_27_100001_translate_media_alt_and_title.php');
        $migration->down(); // back to the schema the legacy texts were written to
        $id = DB::table('curator')->insertGetId([
            'tenant_id' => $this->tenant->id, 'disk' => 'public', 'name' => 'lake', 'path' => 'media/1/lake.png',
            'type' => 'image/png', 'ext' => 'png', 'alt' => 'Ein See im Abendlicht', 'title' => 'Seeblick', 'copyright' => 'Stadtwerke',
        ]);
        $row = fn () => DB::table('curator')->find($id);

        $migration->up();
        $migration->up();
        $this->assertSame(['de' => 'Ein See im Abendlicht'], json_decode($row()->alt, true));
        $this->assertSame(['de' => 'Seeblick'], json_decode($row()->title, true));
        $this->assertSame('Stadtwerke', $row()->copyright);

        $migration->down();
        $this->assertSame('Ein See im Abendlicht', $row()->alt);
        $this->assertSame('Seeblick', $row()->title);

        $migration->up();
        $later->up();
    }

    public function test_the_migration_keeps_a_legacy_text_that_looks_like_json_as_the_default_language_text(): void
    {
        $later = require database_path('migrations/2026_12_10_100000_translate_media_copyright_caption_and_description.php');
        $later->down();
        $migration = require database_path('migrations/2026_11_27_100001_translate_media_alt_and_title.php');
        $migration->down(); // back to the schema the legacy texts were written to
        $id = DB::table('curator')->insertGetId([
            'tenant_id' => $this->tenant->id, 'disk' => 'public', 'name' => 'lake', 'path' => 'media/1/lake.png',
            'type' => 'image/png', 'ext' => 'png', 'title' => '{"subject":"Lake"}',
        ]);

        $migration->up();

        $this->assertSame(['de' => '{"subject":"Lake"}'], json_decode(DB::table('curator')->find($id)->title, true));
        $later->up();
    }
}
