<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Filament\Settings;

use App\Filament\Pages\ManageSiteSettings;
use App\Models\FooterNavigation;
use App\Models\Navigation;
use App\Models\Page;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\GeneralSettings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManageSiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant']);
        $this->user = User::factory()->admin()->create();
        $this->actingAs($this->user);
        Filament::setTenant($this->tenant);
    }

    protected function tearDown(): void
    {
        Filament::setTenant(null);
        parent::tearDown();
    }

    public function test_page_renders(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->assertSuccessful();
    }

    public function test_navigation_record_is_created_on_mount(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->assertSuccessful();

        $this->assertDatabaseHas('navigations', [
            'tenant_id' => $this->tenant->id,
        ]);
    }

    public function test_footer_record_is_created_on_mount(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->assertSuccessful();

        $this->assertDatabaseHas('footer_navigations', [
            'tenant_id' => $this->tenant->id,
        ]);
    }

    public function test_site_name_saves(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->fillForm([
                'site_name' => 'My Sustainability Dashboard',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        app()->forgetInstance(GeneralSettings::class);
        $settings = app(GeneralSettings::class);
        $this->assertEquals('My Sustainability Dashboard', $settings->site_name);
    }

    public function test_site_name_is_required(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->fillForm([
                'site_name' => '',
            ])
            ->call('save')
            ->assertHasFormErrors(['site_name']);
    }

    public function test_search_indexing_is_off_by_default_and_saves(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->assertFormSet(['search_indexing' => false])
            ->fillForm(['search_indexing' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        app()->forgetInstance(GeneralSettings::class);
        $this->assertTrue(app(GeneralSettings::class)->search_indexing);
    }

    public function test_search_indexing_cannot_be_switched_on_where_the_environment_locks_it(): void
    {
        config(['dashboard.search_indexing' => false]);

        Livewire::test(ManageSiteSettings::class)
            ->assertFormFieldDisabled('search_indexing');
    }

    public function test_english_translation_active_saves(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->fillForm([
                'english_translation_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        app()->forgetInstance(GeneralSettings::class);
        $settings = app(GeneralSettings::class);
        $this->assertFalse($settings->english_translation_active);
    }

    public function test_site_active_saves(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->assertFormSet(['site_active' => true])
            ->fillForm([
                'site_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        app()->forgetInstance(GeneralSettings::class);
        $settings = app(GeneralSettings::class);
        $this->assertFalse($settings->site_active);
    }

    public function test_block_toggle_switches_a_social_link_off_and_on(): void
    {
        $page = Livewire::test(ManageSiteSettings::class)
            ->fillForm(['social_links' => ['item-a' => ['link' => 'https://example.org/profile', 'title' => 'Profile']]]);

        $itemKey = array_key_first($page->get('data.social_links'));
        $toggle = TestAction::make('toggle_block_active')
            ->schemaComponent('social_links', 'form')
            ->arguments(['item' => $itemKey]);

        $html = $page->html();
        $this->assertMatchesRegularExpression('/role="switch"[^>]*aria-checked="true"|aria-checked="true"[^>]*role="switch"/s', $html);
        // The switch must only show a loading state for its own request, not for every Livewire round trip.
        $this->assertMatchesRegularExpression('/wire:loading\.attr="disabled"[^>]*wire:target="[^"]*toggle_block_active/s', $html);

        $page->callAction($toggle);
        $this->assertFalse($page->get("data.social_links.{$itemKey}.is_active"));

        $page->callAction($toggle);
        $this->assertTrue($page->get("data.social_links.{$itemKey}.is_active"));
    }

    public function test_no_dropdown_enabled_toggle_in_form(): void
    {
        $component = Livewire::test(ManageSiteSettings::class);

        // Children should always be visible (no dropdown_enabled toggle)
        // The form should not contain dropdown_enabled or show_language_switcher fields
        $component->assertFormFieldDoesNotExist('dropdown_enabled');
        $component->assertFormFieldDoesNotExist('show_language_switcher');
    }

    public function test_footer_column_count_saves_and_derives_layout_type(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->fillForm([
                'columns' => 4,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $footer = FooterNavigation::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)
            ->first();

        $this->assertEquals('multi-column', $footer->layout_type);
        $this->assertEquals(4, $footer->columns);
    }

    public function test_footer_single_column_derives_multi_column_layout(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->fillForm([
                'columns' => 1,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $footer = FooterNavigation::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)
            ->first();

        $this->assertEquals('multi-column', $footer->layout_type);
        $this->assertEquals(1, $footer->columns);
    }

    public function test_footer_social_links_enabled_saves(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->fillForm([
                'social_links_enabled' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $footer = FooterNavigation::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)
            ->first();

        $this->assertFalse($footer->social_links_enabled);
    }

    public function test_footer_copyright_text_is_not_overwritten_on_save(): void
    {
        // Set copyright_text directly on the model (field is no longer in the form)
        $footer = FooterNavigation::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)
            ->first() ?? FooterNavigation::getOrCreateInstance();
        $footer->setTranslation('copyright_text', 'de', '(c) 2025 Test Company');
        $footer->save();

        // Save the form without touching copyright_text
        Livewire::test(ManageSiteSettings::class)
            ->call('save')
            ->assertHasNoFormErrors();

        // Verify existing copyright_text was preserved
        $footer->refresh();
        $deCopyright = $footer->getTranslation('copyright_text', 'de', false);
        $this->assertEquals('(c) 2025 Test Company', $deCopyright);
    }

    public function test_form_loads_existing_data_from_all_sources(): void
    {
        $settings = app(GeneralSettings::class);
        $settings->site_name = 'Existing Site';
        $settings->english_translation_active = false;
        $settings->save();
        app()->forgetInstance(GeneralSettings::class);

        Navigation::withoutGlobalScope('tenant')->create([
            'tenant_id' => $this->tenant->id,
            'navigation_items' => ['de' => [], 'en' => []],
            'dropdown_enabled' => true,
        ]);

        FooterNavigation::withoutGlobalScope('tenant')->create([
            'tenant_id' => $this->tenant->id,
            'footer_navigation_items' => ['de' => [], 'en' => []],
            'social_links' => ['de' => [], 'en' => []],
            'layout_type' => 'grid',
            'columns' => 4,
            'social_links_enabled' => false,
            'copyright_text' => ['de' => 'Test Copyright', 'en' => 'Test Copyright EN'],
        ]);

        Livewire::test(ManageSiteSettings::class)
            ->assertFormSet([
                'site_name' => 'Existing Site',
                'english_translation_active' => false,
                'columns' => 4,
                'social_links_enabled' => false,
            ]);
    }

    public function test_collapsed_page_item_shows_its_label(): void
    {
        $page = Page::factory()->create(['tenant_id' => $this->tenant->id]);

        Navigation::withoutGlobalScope('tenant')->create([
            'tenant_id' => $this->tenant->id,
            'navigation_items' => array_fill_keys(['de', 'en'], [[
                'type' => 'page',
                'page_id' => $page->id,
                'label' => ['de' => 'Kontaktseite im Menü', 'en' => 'Contact in menu'],
                'url' => ['de' => '/kontakt', 'en' => '/en/contact'],
            ]]),
            'dropdown_enabled' => true,
        ]);

        Livewire::test(ManageSiteSettings::class)
            ->assertSee(app()->getLocale() === 'de' ? 'Kontaktseite im Menü' : 'Contact in menu');
    }

    public function test_saving_keeps_label_and_url_of_existing_page_items(): void
    {
        $page = Page::factory()->create(['tenant_id' => $this->tenant->id, 'is_public' => true]);
        $item = [
            'type' => 'page',
            'page_id' => $page->id,
            'label' => ['de' => 'Kontakt', 'en' => 'Contact'],
            'url' => ['de' => '/kontakt', 'en' => '/en/contact'],
        ];

        Navigation::withoutGlobalScope('tenant')->create([
            'tenant_id' => $this->tenant->id,
            'navigation_items' => array_fill_keys(['de', 'en'], [$item]),
            'dropdown_enabled' => true,
        ]);

        Livewire::test(ManageSiteSettings::class)
            ->call('save')
            ->assertHasNoFormErrors();

        $saved = Navigation::withoutGlobalScope('tenant')->where('tenant_id', $this->tenant->id)->first()
            ->getTranslation('navigation_items', app()->getLocale())[0];

        $this->assertSame($item['label'], $saved['label']);
        $this->assertSame($item['url'], $saved['url']);
    }

    public function test_new_page_item_keeps_label_and_url_on_save(): void
    {
        $page = Page::factory()->create(['tenant_id' => $this->tenant->id, 'is_public' => true]);

        $component = Livewire::test(ManageSiteSettings::class)
            ->fillForm(['navigation_items' => [['type' => 'page', 'page_id' => null, 'children' => []]]]);
        $key = array_key_first($component->get('data.navigation_items'));

        $component
            ->set("data.navigation_items.{$key}.page_id", $page->id)
            ->call('save')
            ->assertHasNoFormErrors();

        $item = Navigation::withoutGlobalScope('tenant')->where('tenant_id', $this->tenant->id)->first()
            ->getTranslation('navigation_items', app()->getLocale())[0];

        $locale = app()->getLocale();
        $this->assertSame($page->getTranslation('title', $locale, false) ?: $page->getTranslation('title', 'de'), $item['label'][$locale] ?? null);
        $this->assertNotEmpty($item['url'][$locale] ?? null);
    }

    public function test_new_footer_page_item_keeps_label_and_url_on_save(): void
    {
        $page = Page::factory()->create(['tenant_id' => $this->tenant->id, 'is_public' => true]);

        $component = Livewire::test(ManageSiteSettings::class)
            ->fillForm(['footer_navigation_items' => [['type' => 'page', 'page_id' => null]]]);
        $key = array_key_first($component->get('data.footer_navigation_items'));

        $component
            ->set("data.footer_navigation_items.{$key}.page_id", $page->id)
            ->call('save')
            ->assertHasNoFormErrors();

        $locale = app()->getLocale();
        $item = FooterNavigation::withoutGlobalScope('tenant')->where('tenant_id', $this->tenant->id)->first()
            ->getTranslation('footer_navigation_items', $locale)[0];

        $this->assertSame($page->getTranslation('title', $locale, false) ?: $page->getTranslation('title', 'de'), $item['label'][$locale] ?? null);
        $this->assertNotEmpty($item['url'][$locale] ?? null);
    }

    public function test_edited_label_wins_over_stored_label_when_both_languages_have_items(): void
    {
        Navigation::withoutGlobalScope('tenant')->create([
            'tenant_id' => $this->tenant->id,
            'navigation_items' => array_fill_keys(['de', 'en'], [[
                'type' => 'manual',
                'label' => ['de' => 'Alt', 'en' => 'Old'],
                'url' => ['de' => 'https://example.org/alt', 'en' => 'https://example.org/old'],
                'children' => [],
            ]]),
            'dropdown_enabled' => true,
        ]);

        $component = Livewire::test(ManageSiteSettings::class);
        $key = array_key_first($component->get('data.navigation_items'));

        $component
            ->set("data.navigation_items.{$key}.label", 'Neu')
            ->set("data.navigation_items.{$key}.url", 'https://example.org/neu')
            ->call('save')
            ->assertHasNoFormErrors();

        $locale = app()->getLocale();
        $other = $locale === 'de' ? 'en' : 'de';
        $item = Navigation::withoutGlobalScope('tenant')->where('tenant_id', $this->tenant->id)->first()
            ->getTranslation('navigation_items', $locale)[0];

        $this->assertSame('Neu', $item['label'][$locale]);
        $this->assertSame('https://example.org/neu', $item['url'][$locale]);
        $this->assertSame($other === 'de' ? 'Alt' : 'Old', $item['label'][$other]);
    }

    public function test_switching_the_item_type_back_does_not_keep_manual_values(): void
    {
        $page = Page::factory()->create(['tenant_id' => $this->tenant->id, 'is_public' => true]);

        Navigation::withoutGlobalScope('tenant')->create([
            'tenant_id' => $this->tenant->id,
            'navigation_items' => array_fill_keys(['de', 'en'], [[
                'type' => 'page',
                'page_id' => $page->id,
                'label' => ['de' => 'Kontakt', 'en' => 'Contact'],
                'url' => ['de' => '/kontakt', 'en' => '/en/contact'],
                'children' => [],
            ]]),
            'dropdown_enabled' => true,
        ]);

        $component = Livewire::test(ManageSiteSettings::class);
        $key = array_key_first($component->get('data.navigation_items'));

        $component
            ->set("data.navigation_items.{$key}.type", 'manual')
            ->set("data.navigation_items.{$key}.label", 'Extern')
            ->set("data.navigation_items.{$key}.url", 'https://manual.test')
            ->set("data.navigation_items.{$key}.type", 'page')
            ->call('save')
            ->assertHasFormErrors(["navigation_items.{$key}.page_id" => 'required']);

        $item = Navigation::withoutGlobalScope('tenant')->where('tenant_id', $this->tenant->id)->first()
            ->getTranslation('navigation_items', app()->getLocale())[0];

        $this->assertNotSame('https://manual.test', $item['url'][app()->getLocale()]);
    }

    public function test_switching_the_footer_item_type_back_does_not_keep_manual_values(): void
    {
        $page = Page::factory()->create(['tenant_id' => $this->tenant->id, 'is_public' => true]);

        $component = Livewire::test(ManageSiteSettings::class)
            ->fillForm(['footer_navigation_items' => [['type' => 'page', 'page_id' => null]]]);
        $key = array_key_first($component->get('data.footer_navigation_items'));

        $component
            ->set("data.footer_navigation_items.{$key}.page_id", $page->id)
            ->set("data.footer_navigation_items.{$key}.type", 'manual')
            ->set("data.footer_navigation_items.{$key}.label", 'Extern')
            ->set("data.footer_navigation_items.{$key}.url", 'https://manual.test')
            ->set("data.footer_navigation_items.{$key}.type", 'page')
            ->call('save')
            ->assertHasFormErrors(["footer_navigation_items.{$key}.page_id" => 'required']);
    }

    public function test_only_admins_can_access(): void
    {
        $nonAdmin = User::factory()->create(['is_admin' => false]);
        $this->actingAs($nonAdmin);

        $this->assertFalse(ManageSiteSettings::canAccess());
    }

    public function test_admins_can_access(): void
    {
        $this->assertTrue(ManageSiteSettings::canAccess());
    }

    public function test_dropdown_enabled_always_saved_as_true(): void
    {
        Livewire::test(ManageSiteSettings::class)
            ->call('save')
            ->assertHasNoFormErrors();

        $navigation = Navigation::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)
            ->first();

        $this->assertTrue($navigation->dropdown_enabled);
    }
}
