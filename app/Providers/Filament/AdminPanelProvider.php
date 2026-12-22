<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\LocalAvatarProvider;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\EditProfile;
use App\Filament\Pages\Tenancy\EditTenantProfile;
use App\Filament\Pages\Tenancy\RegisterTenant;
use App\Http\Controllers\DashboardPackageDownloadController;
use App\Http\Middleware\EnsureTwoFactorAuthenticationWhereRequired;
use App\Http\Middleware\LocaleDetector;
use App\Http\Middleware\SetFilamentDefaultTenant;
use App\Models\Media;
use App\Models\Tenant;
use App\Services\Media\MediaLibrary;
use Awcodes\Curator\CuratorPlugin;
use Awcodes\Curator\Facades\Curator;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Forms\Components\Builder;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Assets\Css;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentIcon;
use Filament\Tables\Table;
use Filament\View\PanelsIconAlias;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;
use Z3d0X\FilamentFabricator\Enums\BlockPickerStyle;
use Z3d0X\FilamentFabricator\FilamentFabricatorPlugin;

class AdminPanelProvider extends PanelProvider
{
    /**
     * Registers frontend assets used by the Filament admin panel.
     */
    public function boot(): void
    {
        FilamentAsset::register([
            // A local file, published by filament:assets. Its URL is built per request,
            // after TrustProxies, so it keeps https behind a TLS-terminating proxy.
            Css::make('admin-overrides', resource_path('css/filament/admin-overrides.css')),
        ]);

        // Library uploads take the largest file a content field accepts (downloads, 25 MB);
        // each picker keeps its own, smaller limit.
        Curator::maxSize(25 * 1024);
        Curator::acceptedFileTypes(MediaLibrary::UPLOAD_TYPES);
        // The package reads this setting from its manager, not from the config file
        Curator::preserveFilenames((bool) config('curator.features.preserve_file_names'));

        // Media still used by content can't be deleted (the model enforces it too).
        Curator::configureDeleteActionsUsing(function (Action $action): void {
            $action->before(function (Action $action): void {
                $library = app(MediaLibrary::class);
                $records = $action->canAccessSelectedRecords() ? $action->getSelectedRecords() : [$action->getRecord()];
                $inUse = collect($records)->filter()->contains(fn (Media $media): bool => $library->usages($media) !== []);

                if ($inUse) {
                    Notification::make()->danger()->title(__('filament.media.in_use'))->send();
                    $action->halt();
                }
            });
        });

        // Use outline icons consistently across all Filament components
        FilamentIcon::register([
            // Table actions
            'actions::delete-action' => 'heroicon-o-trash',
            'actions::edit-action' => 'heroicon-o-pencil-square',
            'actions::view-action' => 'heroicon-o-eye',
            'actions::force-delete-action' => 'heroicon-o-trash',
            'actions::restore-action' => 'heroicon-o-arrow-uturn-left',
            'actions::replicate-action' => 'heroicon-o-square-2-stack',
            'actions::detach-action' => 'heroicon-o-x-mark',
            'actions::dissociate-action' => 'heroicon-o-x-mark',

            // Builder item actions
            'forms::components.builder.actions.delete' => 'heroicon-o-trash',
            'forms::components.builder.actions.clone' => 'heroicon-o-square-2-stack',
            'forms::components.builder.actions.collapse' => 'heroicon-o-chevron-up',
            'forms::components.builder.actions.expand' => 'heroicon-o-chevron-down',
            'forms::components.builder.actions.move-down' => 'heroicon-o-arrow-down',
            'forms::components.builder.actions.move-up' => 'heroicon-o-arrow-up',
            'forms::components.builder.actions.reorder' => 'heroicon-o-arrows-up-down',

            // Repeater item actions
            'forms::components.repeater.actions.delete' => 'heroicon-o-trash',
            'forms::components.repeater.actions.clone' => 'heroicon-o-square-2-stack',
            'forms::components.repeater.actions.collapse' => 'heroicon-o-chevron-up',
            'forms::components.repeater.actions.expand' => 'heroicon-o-chevron-down',
            'forms::components.repeater.actions.move-down' => 'heroicon-o-arrow-down',
            'forms::components.repeater.actions.move-up' => 'heroicon-o-arrow-up',
            'forms::components.repeater.actions.reorder' => 'heroicon-o-arrows-up-down',

            // Panel chrome: theme switcher and dashboard (tenant) menu
            PanelsIconAlias::THEME_SWITCHER_LIGHT_BUTTON => 'heroicon-o-sun',
            PanelsIconAlias::THEME_SWITCHER_DARK_BUTTON => 'heroicon-o-moon',
            PanelsIconAlias::THEME_SWITCHER_SYSTEM_BUTTON => 'heroicon-o-computer-desktop',
            PanelsIconAlias::TENANT_MENU_TOGGLE_BUTTON => 'heroicon-o-chevron-down',
            PanelsIconAlias::TENANT_MENU_PROFILE_BUTTON => 'heroicon-o-cog-6-tooth',
            PanelsIconAlias::TENANT_MENU_BILLING_BUTTON => 'heroicon-o-credit-card',
            PanelsIconAlias::TENANT_MENU_REGISTRATION_BUTTON => 'heroicon-o-plus',
        ]);

        // Override filter and column toggle icons to outline. Filters apply on change,
        // as before Filament 4 (it defers them behind an "apply" button by default).
        Table::configureUsing(function (Table $table): void {
            $table->filtersTriggerAction(fn ($action) => $action->icon('heroicon-o-funnel'));
            $table->toggleColumnsTriggerAction(fn ($action) => $action->icon('heroicon-o-view-columns'));
            $table->deferFilters(false);
            // Dates follow the interface language: German format in German, English otherwise
            $table->defaultDateDisplayFormat(fn (): string => __('filament.date_format'));
            $table->defaultDateTimeDisplayFormat(fn (): string => __('filament.date_time_format'));
        });
        Schema::configureUsing(function (Schema $schema): void {
            $schema->defaultDateDisplayFormat(fn (): string => __('filament.date_format'));
            $schema->defaultDateTimeDisplayFormat(fn (): string => __('filament.date_time_format'));
        });

        // Filament 4 lets these layout components span one grid column; the forms were
        // laid out for the full-width default of Filament 3.
        Fieldset::configureUsing(fn (Fieldset $fieldset) => $fieldset->columnSpanFull());
        Grid::configureUsing(fn (Grid $grid) => $grid->columnSpanFull());
        Section::configureUsing(fn (Section $section) => $section->columnSpanFull());

        // Filament lowercases the first letter of the builder label in "Add to …", which
        // breaks German nouns ("Zu hero-Blöcke hinzufügen").
        Builder::configureUsing(fn (Builder $builder) => $builder->addActionLabel(
            fn (Builder $component): string => __('filament-forms::components.builder.actions.add.label', ['label' => $component->getLabel()]),
        ));
    }

    /**
     * Configure the Filament admin panel with tenancy, tenant pages, navigation, resources, widgets, middleware, plugins, and authentication middleware.
     */
    public function panel(Panel $panel): Panel
    {
        // Enable tenancy on the panel to allow Filament::getTenant() to work in tests
        $panel->tenant(Tenant::class);

        // Register tenant UI pages so route-based navigation works in all environments
        $panel
            ->tenantRegistration(RegisterTenant::class)
            ->tenantProfile(EditTenantProfile::class)
            ->tenantMenuItems([
                'register' => MenuItem::make()
                    ->label(fn (): string => __('filament.pages.register_dashboard.title'))
                    ->visible(fn (): bool => (bool) Auth::user()?->is_admin),
                'profile' => MenuItem::make()
                    ->label(fn (): string => __('filament.pages.edit_dashboard_config.title'))
                    ->icon('heroicon-o-cog-6-tooth')
                    ->visible(fn (): bool => (bool) Auth::user()?->is_admin),
            ]);

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // Avoid calling a third-party avatar service from the browser (DSB requirement)
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            ->brandName(fn (): string => __('filament.brand_name'))
            ->brandLogo(fn (): string => asset('images/branding/cividash-logo.svg'))
            ->darkModeBrandLogo(fn (): string => asset('images/branding/cividash-logo-dark.svg'))
            ->brandLogoHeight('2rem')
            // Status set in bootstrap/app.php when the media storage fails
            ->registerErrorNotification(
                title: fn (): string => __('filament.media.storage_error.title'),
                body: fn (): string => __('filament.media.storage_error.body'),
                statusCode: 507,
            )
            ->favicon(fn (): string => asset('images/branding/cividash-favicon.png'))
            ->navigationGroups([
                NavigationGroup::make(fn (): string => __('filament.navigation.groups.content')),
                NavigationGroup::make(fn (): string => __('filament.navigation.groups.data')),
                NavigationGroup::make(fn (): string => __('filament.navigation.groups.categories')),
                NavigationGroup::make(fn (): string => __('filament.navigation.groups.settings')),
                NavigationGroup::make(fn (): string => __('filament.navigation.groups.system')),
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarCollapsibleOnDesktop()
            // Inter is self-hosted (resources/css/admin-fonts.css, loaded below)
            // instead of Filament's Bunny Fonts CDN default (DSB requirement).
            ->font('Inter', provider: LocalFontProvider::class)
            ->login(Login::class)
            // "Required" registers the set-up page and route middleware; the
            // middleware decides per user (see its class comment).
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ], isRequired: true)
            ->multiFactorAuthenticationRequiredMiddlewareName(EnsureTwoFactorAuthenticationWhereRequired::class)
            // Registers <dotlottie-wc> with the self-hosted WASM renderer; built by
            // Vite from npm, see resources/js/admin/dotlottie.js.
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => app(Vite::class)(['resources/js/admin/dotlottie.js', 'resources/css/admin-fonts.css', 'resources/css/admin-contrast.css'])
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn () => config('integrations.keycloak_sso.enabled')
                    ? view('filament.components.keycloak-login-button')
                    : ''
            )
            ->globalSearch(false)
            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label(fn (): string => __('filament.pages.edit_profile.title'))
                    ->icon('heroicon-o-user-circle')
                    ->url(fn (): string => Filament::getTenant()
                        ? EditProfile::getUrl(tenant: Filament::getTenant())
                        : '#'
                    ),
            ])
            ->colors([
                // WCAG 2.1 AA, brand tones from the logo: #C83D10 carries white
                // button text (shade 600 light, 500 dark) and light-mode links at 5.1:1;
                // dark-mode links use shade 400 #EC640F at 5.4:1 on the dark panel.
                // Green-700 as shade 500 puts the light-mode success action at 5.9:1.
                'primary' => array_replace(Color::generateV3Palette('#C83D10'), [
                    400 => '236, 100, 15',
                    600 => '200, 61, 16',
                ]),
                'success' => Color::generateV3Palette('#15803d'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationItems([
                NavigationItem::make('dashboard-config')
                    ->label(fn (): string => __('filament.pages.edit_dashboard_config.title'))
                    ->group(fn (): string => __('filament.navigation.groups.settings'))
                    ->icon('heroicon-o-window')
                    ->sort(24)
                    ->url(fn (): string => Filament::getTenant()
                        ? route('filament.admin.tenant.profile', ['tenant' => Filament::getTenant()])
                        : '#'
                    )
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.tenant.profile'))
                    ->visible(fn (): bool => (bool) Auth::user()?->is_admin),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                // LocaleDetector must run after session is started so Auth::user() works
                LocaleDetector::class,
            ])
            ->plugins([
                SpatieTranslatablePlugin::make()
                    ->defaultLocales(['de', 'en']),
                FilamentFabricatorPlugin::make()
                    ->blockPickerStyle(BlockPickerStyle::Modal),
                CuratorPlugin::make()
                    ->label(fn (): string => __('filament.media.label'))
                    ->pluralLabel(fn (): string => __('filament.media.plural_label'))
                    ->navigationGroup(fn (): string => __('filament.navigation.groups.content'))
                    ->navigationIcon('heroicon-o-photo')
                    ->navigationSort(5),
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            // A plain route, so the package streams from disk instead of through a Livewire response.
            ->authenticatedTenantRoutes(function (): void {
                Route::get('dashboard-transfer/package', DashboardPackageDownloadController::class)->name('dashboard-transfer.package');
            })
            // Persistent, so Livewire updates on pages without a tenant in the URL (dashboard
            // registration) restore the same tenant as the page load; Filament 4+ rejects a mismatch.
            ->authMiddleware([
                SetFilamentDefaultTenant::class,
            ], isPersistent: true);
    }
}
