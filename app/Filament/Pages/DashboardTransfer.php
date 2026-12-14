<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Pages;

use App\Models\Tenant;
use App\Services\Transfer\DashboardPackageImporter;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

/**
 * Moves the complete content of a dashboard to another dashboard or installation:
 * download a package here, check it with a dry run there, then import it.
 */
class DashboardTransfer extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'dashboard-transfer';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?int $navigationSort = 41;

    protected string $view = 'filament.pages.dashboard-transfer';

    public ?array $data = [];

    /** @var array{counts: array<string, array{deleted: int, created: int}>, errors: list<string>, warnings: list<string>}|null */
    public ?array $lastReport = null;

    public ?string $lastMode = null;

    public static function getNavigationGroup(): ?string
    {
        return __('filament.navigation.groups.settings');
    }

    public function getTitle(): string|Htmlable
    {
        return __('filament.pages.dashboard_transfer.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament.pages.dashboard_transfer.navigation_label');
    }

    public static function canAccess(): bool
    {
        return (bool) Filament::auth()->user()?->is_admin;
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('filament.pages.dashboard_transfer.export.action'))
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('filament.admin.dashboard-transfer.package', ['tenant' => Filament::getTenant()])),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.pages.dashboard_transfer.export.section_title'))
                    ->description(__('filament.pages.dashboard_transfer.export.section_description'))
                    ->icon('heroicon-o-arrow-down-tray'),
                Section::make(__('filament.pages.dashboard_transfer.import.section_title'))
                    ->description(__('filament.pages.dashboard_transfer.import.section_description'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->schema([
                        FileUpload::make('file')
                            ->label(__('filament.pages.dashboard_transfer.import.file_label'))
                            ->helperText(__('filament.pages.dashboard_transfer.import.file_hint'))
                            ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed'])
                            ->maxSize(25600)
                            ->required()
                            // Stays a Livewire upload: only this form's own file can be imported, and Livewire prunes abandoned ones.
                            ->storeFiles(false),
                    ]),
            ])
            ->statePath('data');
    }

    public function dryRun(): void
    {
        $this->runImport(dryRun: true);
    }

    public function commitImport(): void
    {
        $this->runImport(dryRun: false);
    }

    private function runImport(bool $dryRun): void
    {
        $file = $this->form->getState()['file'] ?? null;
        $file = is_array($file) ? reset($file) : $file;
        if (! $file instanceof TemporaryUploadedFile || ! $file->exists()) {
            Notification::make()->title(__('filament.pages.dashboard_transfer.notifications.missing_file'))->danger()->send();

            return;
        }

        /** @var Tenant $tenant */
        $tenant = Filament::getTenant();
        $this->lastMode = $dryRun ? 'dry_run' : 'commit';
        $copy = null;
        try {
            $report = app(DashboardPackageImporter::class)->import($tenant, $this->localCopy($file, $copy), $dryRun);
            $this->lastReport = ['counts' => $report->counts, 'errors' => $report->errors, 'warnings' => $report->warnings];
        } catch (Throwable $e) {
            report($e);
            $this->lastReport = ['counts' => [], 'errors' => [$e->getMessage()], 'warnings' => []];
        } finally {
            if ($copy !== null) {
                @unlink($copy);
            }
        }

        if ($this->lastReport['errors'] !== []) {
            // A package that cannot be imported is not kept on the server.
            $file->delete();
            $this->form->fill();
            Notification::make()->title(__('filament.pages.dashboard_transfer.notifications.failed'))->danger()->send();

            return;
        }

        Notification::make()
            ->title(__('filament.pages.dashboard_transfer.notifications.'.($dryRun ? 'dry_run_ok' : 'commit_ok')))
            ->success()->send();

        if (! $dryRun) {
            $file->delete();
            $this->form->fill();
        }
    }

    /** ZipArchive needs a local file; uploads on a remote disk (e.g. S3) are copied first. */
    private function localCopy(TemporaryUploadedFile $file, ?string &$copy): string
    {
        $disk = config('livewire.temporary_file_upload.disk') ?? config('filesystems.default');
        if (config("filesystems.disks.{$disk}.driver") === 'local') {
            return $file->getRealPath();
        }

        $copy = (string) tempnam(sys_get_temp_dir(), 'dashboard-upload');
        file_put_contents($copy, $file->readStream());

        return $copy;
    }
}
