<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Media;

use App\Filament\Media\CreateMedia;
use App\Filament\Media\EditMedia;
use App\Models\Media;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Media\MediaLibrary;
use Awcodes\Curator\Resources\Media\Pages\ListMedia;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class MediaEditPageTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->tenant = Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant']);
        $this->user = User::factory()->admin()->create(['first_name' => 'Erika', 'last_name' => 'Muster', 'locale' => 'de']);
        $this->actingAs($this->user);
        Filament::setTenant($this->tenant);
    }

    protected function tearDown(): void
    {
        Filament::setTenant(null);
        parent::tearDown();
    }

    private function adopted(): Media
    {
        Storage::disk('public')->put('uploads/lake.png', UploadedFile::fake()->image('lake.png')->getContent());

        return app(MediaLibrary::class)->adopt('uploads/lake.png', $this->tenant->id);
    }

    private function editPage(Media $media): TestResponse
    {
        return $this->get("/admin/{$this->tenant->id}/media/{$media->id}/edit")->assertOk();
    }

    public function test_an_upload_on_the_create_page_records_who_uploaded_it(): void
    {
        Livewire::test(CreateMedia::class)
            ->set('data.file', UploadedFile::fake()->image('lake.png'))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($this->user->id, Media::sole()->uploaded_by);
    }

    public function test_a_multi_upload_records_who_uploaded_the_files(): void
    {
        Livewire::test(ListMedia::class)
            ->callAction('curator_multi_upload', ['files' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')]])
            ->assertHasNoActionErrors();

        $this->assertSame([$this->user->id, $this->user->id], Media::pluck('uploaded_by')->all());
    }

    public function test_the_uploader_of_an_adopted_file_is_unknown_and_shown_as_a_dash(): void
    {
        auth()->logout();
        $media = $this->adopted();
        $this->assertNull($media->uploaded_by);

        $this->actingAs($this->user);
        $this->editPage($media)->assertSeeInOrder(['Hochgeladen von', '–']);
    }

    public function test_deleting_the_uploader_keeps_the_file(): void
    {
        $media = $this->adopted();
        $other = User::factory()->create();
        $media->forceFill(['uploaded_by' => $other->id])->saveQuietly();

        $other->delete();

        $this->assertNull($media->fresh()->uploaded_by);
    }

    public function test_the_details_show_upload_date_and_time_and_the_uploader_by_admin_language(): void
    {
        $media = $this->adopted();
        $media->forceFill(['uploaded_by' => $this->user->id, 'created_at' => Carbon::parse('2026-11-26 15:33', 'Europe/Berlin')])->saveQuietly();

        $this->editPage($media)
            ->assertSeeInOrder(['Hochgeladen am', '26.11.2026, 15:33', 'Hochgeladen von', 'Erika Muster', 'Dashboard', 'Test Tenant'])
            ->assertDontSee('Verzeichnis');

        $this->user->update(['locale' => 'en']);
        $this->editPage($media)->assertSee('11/26/2026, 3:33 PM');
    }

    public function test_the_edit_page_header_lists_delete_view_save_like_the_other_edit_pages(): void
    {
        $response = $this->editPage($this->adopted());

        $header = str($response->getContent())->between('fi-header', 'fi-page-content')->toString();
        $this->assertMatchesRegularExpression('/Löschen.*Anzeigen.*Speichern/s', $header);
    }

    public function test_the_preview_is_a_section_without_tabs_or_external_alt_text_link(): void
    {
        $html = $this->editPage($this->adopted())->assertDontSee('w3.org/WAI', false)->getContent();

        $this->assertMatchesRegularExpression('/class="fi-section-header-heading"[^>]*>\s*Vorschau/', $html);
        $this->assertDoesNotMatchRegularExpression('/role="tab"[^>]*>(?:(?!<\/button>).)*Vorschau/s', $html);
    }

    public function test_one_language_switch_in_the_header_edits_every_text_per_language_and_an_empty_language_shows_the_fallback(): void
    {
        $media = $this->adopted();
        $media->setTranslation('alt', 'de', 'Ein See')->setTranslation('copyright', 'de', 'Stadtwerke')->saveQuietly();

        $header = str($this->editPage($media)->getContent())->between('fi-header', 'fi-page-content')->toString();
        $this->assertStringContainsString('wire:model.live="activeLocale"', $header);

        $page = Livewire::test(EditMedia::class, ['record' => $media->getKey()])
            ->assertSet('activeLocale', 'de')
            ->assertSchemaComponentDoesNotExist('translations')
            ->assertSet('data.alt.de', 'Ein See');
        foreach (['alt', 'title', 'copyright', 'caption', 'description'] as $field) {
            $page->assertFormFieldVisible("{$field}.de")->assertFormFieldHidden("{$field}.en");
        }

        $page->set('activeLocale', 'en')
            ->assertFormFieldHidden('alt.de')
            ->assertFormFieldVisible('alt.en')
            ->assertSee(__('filament.media.uses_default_locale', ['locale' => 'DE']))
            ->set('data.alt.en', 'A lake')
            ->set('data.title.en', 'Lake')
            ->set('data.copyright.en', 'Public utilities')
            ->set('data.caption.en', 'At the shore')
            ->set('data.description.en', 'The lake in the evening')
            ->set('data.caption.de', 'Am Ufer')
            ->call('save')
            ->assertHasNoFormErrors();

        $media->refresh();
        $this->assertSame(['de' => 'Ein See', 'en' => 'A lake'], array_filter($media->getTranslations('alt')));
        $this->assertSame('Lake', $media->getTranslation('title', 'en'));
        $this->assertSame('lake', $media->getTranslation('title', 'de'), 'the adopted file name stays the German title');
        $this->assertSame(['de' => 'Stadtwerke', 'en' => 'Public utilities'], array_filter($media->getTranslations('copyright')));
        $this->assertSame(['de' => 'Am Ufer', 'en' => 'At the shore'], array_filter($media->getTranslations('caption')));
        $this->assertSame(['en' => 'The lake in the evening'], array_filter($media->getTranslations('description')));
    }

    public function test_an_error_in_a_hidden_language_switches_to_that_language_so_it_is_seen(): void
    {
        $media = $this->adopted();

        Livewire::test(EditMedia::class, ['record' => $media->getKey()])
            ->set('activeLocale', 'en')
            ->set('data.alt.en', str_repeat('a', 256))
            ->set('activeLocale', 'de')
            ->call('save')
            ->assertHasFormErrors(['alt.en' => 'max'])
            ->assertSet('activeLocale', 'en')
            ->assertFormFieldVisible('alt.en');

        // An error in the language on screen keeps it, even when another language fails as well
        Livewire::test(EditMedia::class, ['record' => $media->getKey()])
            ->set('data.alt.en', str_repeat('a', 256))
            ->set('data.title.de', str_repeat('t', 256))
            ->call('save')
            ->assertHasFormErrors(['alt.en', 'title.de'])
            ->assertSet('activeLocale', 'de');

        Livewire::test(CreateMedia::class)
            ->set('data.file', UploadedFile::fake()->image('lake.png'))
            ->set('data.copyright.en', str_repeat('c', 256))
            ->call('create')
            ->assertHasFormErrors(['copyright.en' => 'max'])
            ->assertSet('activeLocale', 'en');
    }

    public function test_a_new_upload_takes_its_file_name_as_title_in_the_default_language(): void
    {
        Livewire::test(CreateMedia::class)
            ->set('data.file', UploadedFile::fake()->image('Hafen am Morgen.png'))
            ->set('activeLocale', 'en')
            ->set('data.alt.en', 'Harbour in the morning')
            ->set('data.copyright.en', 'Port authority')
            ->call('create')
            ->assertHasNoFormErrors();

        $media = Media::sole();
        $this->assertSame('Hafen am Morgen', $media->getTranslation('title', 'de'));
        $this->assertSame('Harbour in the morning', $media->getTranslation('alt', 'en'));
        $this->assertSame('Port authority', $media->getTranslation('copyright', 'en'));
        $this->assertSame('Hafen am Morgen', $media->toArray()['title'], 'the package reads a string');
    }
}
