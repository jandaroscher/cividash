<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Services\Transfer;

use App\Models\Page;
use App\Models\Tenant;
use App\Models\Theme;
use App\Services\Media\MediaLibrary;
use App\Settings\TenantAwareDatabaseSettingsRepository;
use App\Support\Media\TenantPathGenerator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Loads a package from DashboardPackageExporter into a dashboard. The package replaces
 * the dashboard's content: everything is written in one transaction, so the dashboard
 * shows either the old or the new content, and a dry run rolls back at the end.
 */
class DashboardPackageImporter
{
    /** @var array<string, array<int, int>> Old id => new id, per table. */
    private array $ids = [];

    /** @var array<string, string> Old file path => new file path. */
    private array $paths = [];

    private DashboardPackageReport $report;

    public function __construct(private readonly MediaLibrary $library, private readonly DashboardPackageExporter $exporter) {}

    /** @throws RuntimeException when the file is not a dashboard package */
    public function import(Tenant $target, string $path, bool $dryRun): DashboardPackageReport
    {
        $this->ids = [];
        $this->paths = [];
        $this->report = $report = new DashboardPackageReport;
        [$zip, $manifest] = $this->open($path);
        $content = json_decode((string) $zip->getFromName('content.json'), true);

        if (($manifest['schema'] ?? null) !== DB::table('migrations')->orderByDesc('id')->value('migration')) {
            $report->warnings[] = __('filament.pages.dashboard_transfer.warnings.other_version');
        }

        $this->validate($content, $zip, $report);
        if ($report->errors !== []) {
            $zip->close();

            return $report;
        }

        $tables = $content['tables'];
        // New names for every file, so the old content keeps its files until the new one is committed.
        $directory = TenantPathGenerator::directory($target->id);
        foreach (array_merge(array_column($tables['curator'], 'path'), $content['files']) as $file) {
            $this->paths[$file] ??= $this->newPath($directory, $file);
        }

        // Only files in the dashboard's own folder that no other dashboard uses; others may be shared.
        $shared = DB::table('curator')->where(fn ($q) => $q->where('tenant_id', '!=', $target->id)->orWhereNull('tenant_id'))->pluck('path')->all();
        $own = fn ($files) => collect($files)->filter(fn ($file) => str_starts_with($file, $directory.'/'))->diff($shared)->values()->all();
        $oldFiles = [[$this->disk(), $own(DB::table('curator')->where('tenant_id', $target->id)->pluck('path'))], ['public', $own($this->exporter->filesOf($target))]];
        $oldPages = DB::table('pages')->where('tenant_id', $target->id)->pluck('id')->all();
        $written = [];

        $this->checkFreeSpace($zip, $report);
        if ($report->errors !== []) {
            $zip->close();

            return $report;
        }

        $level = DB::transactionLevel();
        try {
            // Files first and outside the transaction, so the dashboard's rows are not locked while they copy.
            if (! $dryRun) {
                foreach ($tables['curator'] as $media) {
                    $this->writeFile($zip, 'media/'.$media['path'], $this->paths[$media['path']], $written, $this->disk());
                }
                foreach ($content['files'] as $file) {
                    $this->writeFile($zip, 'files/'.$file, $this->paths[$file], $written, 'public');
                }
            }

            DB::beginTransaction();
            $this->replaceRows($target, $tables, $report);
            $this->remapJsonIds($target);
            // Theme first: settings equal to what the target inherits from it are not pinned.
            $this->assignTheme($target, $content['theme'] ?? null, $report);
            $this->replaceSettings($target, $content['settings'], $report);
            $dryRun ? DB::rollBack() : DB::commit();
            if ($dryRun) {
                $zip->close();

                return $report;
            }
        } catch (UniqueConstraintViolationException $e) {
            $this->rollBackTo($level);
            $this->discard($written);
            $zip->close();
            $report->errors[] = __('filament.pages.dashboard_transfer.errors.conflict', ['detail' => Str::limit($e->getPrevious()?->getMessage() ?? $e->getMessage(), 300)]);

            return $report;
        } catch (Throwable $e) {
            $this->rollBackTo($level);
            $this->discard($written);
            $zip->close();
            throw $e;
        }
        $zip->close();

        // The new content is committed: a cleanup problem is reported, not shown as a failed import.
        try {
            foreach ($oldFiles as [$disk, $files]) {
                Storage::disk($disk)->delete($files);
            }
            // Rows were written without model events, so the cached page responses are cleared here.
            Page::withoutGlobalScopes()->where('tenant_id', $target->id)->get()->each->flushContentCache();
            foreach ($oldPages as $id) {
                (new Page)->forceFill(['id' => $id, 'tenant_id' => $target->id])->flushContentCache();
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $report;
    }

    /** @return array{ZipArchive, array<string, mixed>} */
    private function open(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException(__('filament.pages.dashboard_transfer.errors.not_a_package'));
        }

        $manifestStat = $zip->statName('manifest.json');
        $manifest = $manifestStat !== false && $manifestStat['size'] <= 1024 * 1024 ? json_decode((string) $zip->getFromName('manifest.json'), true) : null;
        $content = $zip->statName('content.json');
        if (! is_array($manifest) || ($manifest['format'] ?? null) !== DashboardPackage::FORMAT || $content === false) {
            $zip->close();
            throw new RuntimeException(__('filament.pages.dashboard_transfer.errors.not_a_package'));
        }
        if (($manifest['version'] ?? null) !== DashboardPackage::VERSION) {
            $zip->close();
            throw new RuntimeException(__('filament.pages.dashboard_transfer.errors.unsupported_version', ['version' => (string) json_encode($manifest['version'] ?? '?')]));
        }
        if ($content['size'] > DashboardPackage::MAX_CONTENT_BYTES) {
            $zip->close();
            throw new RuntimeException(__('filament.pages.dashboard_transfer.errors.invalid_content'));
        }

        return [$zip, $manifest];
    }

    /** Checks the whole package before any row is touched, so a broken package changes nothing. */
    private function validate(mixed $content, ZipArchive $zip, DashboardPackageReport $report): void
    {
        $invalid = __('filament.pages.dashboard_transfer.errors.invalid_content');
        if (! is_array($content) || ! is_array($content['tables'] ?? null) || ! is_array($content['settings'] ?? null)
            || ! is_array($content['files'] ?? null) || ! (is_string($content['theme'] ?? null) || ($content['theme'] ?? null) === null)) {
            $report->errors[] = $invalid;

            return;
        }

        $valid = true;
        foreach (array_merge(array_keys(DashboardPackage::TABLES), [DashboardPackage::PIVOT]) as $table) {
            $rows = $content['tables'][$table] ?? null;
            $ids = is_array($rows) ? array_column($rows, 'id') : [];
            $broken = ! is_array($rows) || ! array_is_list($rows) || array_filter($rows, fn ($row) => ! is_array($row)) !== []
                || ($table !== DashboardPackage::PIVOT && (count($ids) !== count($rows)
                    || array_filter($ids, fn ($id) => ! is_int($id)) !== [] || count(array_unique($ids)) !== count($ids)));
            if ($broken) {
                $report->errors[] = __('filament.pages.dashboard_transfer.errors.invalid_table', ['table' => $table]);
                $valid = false;

                continue;
            }
            // A package from a newer version may carry columns this installation lacks.
            $unknown = array_diff(array_keys(array_merge([], ...$rows)), Schema::getColumnListing($table));
            if ($unknown !== []) {
                $report->errors[] = __('filament.pages.dashboard_transfer.errors.unknown_columns', ['table' => $table, 'columns' => implode(', ', $unknown)]);
            }
        }

        foreach ($content['settings'] as $setting) {
            if (! is_array($setting) || ! is_string($setting['group'] ?? null) || ! is_string($setting['name'] ?? null) || ! is_string($setting['payload'] ?? null)) {
                $report->errors[] = $invalid;
                $valid = false;
                break;
            }
        }

        if (! $valid) {
            return;
        }

        foreach ($content['tables']['curator'] as $media) {
            if (! is_string($media['disk'] ?? null)) {
                $report->errors[] = __('filament.pages.dashboard_transfer.errors.invalid_table', ['table' => 'curator']);
            } elseif (! DashboardPackage::allowedFile($media['path'] ?? null)) {
                $report->errors[] = __('filament.pages.dashboard_transfer.errors.file_type', ['path' => (string) json_encode($media['path'] ?? null)]);
            } elseif ($zip->locateName('media/'.$media['path']) === false) {
                $report->errors[] = __('filament.pages.dashboard_transfer.errors.missing_file', ['path' => $media['path']]);
            }
        }
        foreach ($content['files'] as $file) {
            if (! DashboardPackage::allowedFile($file)) {
                $report->errors[] = __('filament.pages.dashboard_transfer.errors.file_type', ['path' => (string) json_encode($file)]);
            } elseif ($zip->locateName('files/'.$file) === false) {
                $report->errors[] = __('filament.pages.dashboard_transfer.errors.missing_file', ['path' => $file]);
            }
        }
    }

    /** @param array<string, list<array<string, mixed>>> $tables */
    private function replaceRows(Tenant $target, array $tables, DashboardPackageReport $report): void
    {
        $tileIds = DB::table('tiles')->where('tenant_id', $target->id)->pluck('id');
        $deletedLinks = DB::table(DashboardPackage::PIVOT)->whereIn('tile_id', $tileIds)->delete();
        foreach (array_reverse(array_keys(DashboardPackage::TABLES)) as $table) {
            $report->counts[$table] = ['deleted' => DB::table($table)->where('tenant_id', $target->id)->delete(), 'created' => 0];
        }

        foreach (DashboardPackage::TABLES as $table => $references) {
            $selfReferences = [];
            foreach ($tables[$table] as $row) {
                $oldId = $row['id'];
                $row = array_diff_key($row, array_flip(DashboardPackage::DROPPED_COLUMNS));
                $row['tenant_id'] = $target->id;

                foreach ($references as $column => $referenced) {
                    if (($row[$column] ?? null) === null) {
                        continue;
                    }
                    if ($referenced === $table) {
                        $selfReferences[$oldId][$column] = $row[$column];
                        $row[$column] = null;
                    } else {
                        $row[$column] = $this->newId($referenced, $row[$column], "{$table}.{$column}");
                    }
                }

                foreach (MediaLibrary::referenceColumns($table) as $column => $kind) {
                    if (array_key_exists($column, $row)) {
                        $row[$column] = $this->library->mapStoredColumn($row[$column], $kind, fn ($v) => $this->mapMedia($v, "{$table}.{$column}"));
                    }
                }

                if ($table === 'curator') {
                    $row['path'] = $this->paths[$row['path']];
                    $row['directory'] = dirname($row['path']);
                    $row['disk'] = $this->disk();
                    $row['source_path'] = null;
                }

                $this->ids[$table][$oldId] = DB::table($table)->insertGetId($row);
                $report->counts[$table]['created']++;
            }

            foreach ($selfReferences as $oldId => $columns) {
                DB::table($table)->where('id', $this->ids[$table][$oldId])->update(array_map(
                    fn ($old) => $this->newId($table, $old, $table),
                    $columns,
                ));
            }
        }

        $links = 0;
        foreach ($tables[DashboardPackage::PIVOT] as $link) {
            $tile = $this->ids['tiles'][$link['tile_id'] ?? null] ?? null;
            $category = $this->ids['categories'][$link['category_id'] ?? null] ?? null;
            if ($tile !== null && $category !== null) {
                DB::table(DashboardPackage::PIVOT)->insert(['tile_id' => $tile, 'category_id' => $category]);
                $links++;
            }
        }
        $report->counts[DashboardPackage::PIVOT] = ['deleted' => $deletedLinks, 'created' => $links];
    }

    /** Navigation items and card grids point at pages and tiles by id; all rows exist now. */
    private function remapJsonIds(Tenant $target): void
    {
        $walk = function (mixed $data, string $where) use (&$walk): mixed {
            if (! is_array($data)) {
                return $data;
            }
            foreach ($data as $key => $item) {
                if ($key === 'page_id' && $item !== null && $item !== '') {
                    $data[$key] = $this->newId('pages', $item, $where);
                } elseif ($key === 'tiles' && is_array($item) && array_is_list($item) && array_filter($item, fn ($id) => ! MediaLibrary::isId($id)) === []) {
                    $data[$key] = array_values(array_filter(array_map(fn ($id) => $this->newId('tiles', $id, $where), $item)));
                } else {
                    $data[$key] = $walk($item, $where);
                }
            }

            return $data;
        };

        foreach (DashboardPackage::ID_COLUMNS as $table => $columns) {
            foreach (DB::table($table)->where('tenant_id', $target->id)->get(array_merge(['id'], $columns)) as $row) {
                $changes = [];
                foreach ($columns as $column) {
                    $decoded = is_string($row->{$column}) ? json_decode($row->{$column}, true) : null;
                    if (is_array($decoded) && ($mapped = $walk($decoded, "{$table}.{$column}")) !== $decoded) {
                        $changes[$column] = json_encode($mapped, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    }
                }
                if ($changes !== []) {
                    DB::table($table)->where('id', $row->id)->update($changes);
                }
            }
        }
    }

    /** @param list<array{group: string, name: string, payload: string}> $settings */
    private function replaceSettings(Tenant $target, array $settings, DashboardPackageReport $report): void
    {
        $kept = DashboardPackage::KEPT_SETTINGS;
        $deleted = DB::table('settings')->where('tenant_id', $target->id)->whereIn('group', DashboardPackage::SETTINGS_GROUPS)->get(['id', 'group', 'name'])
            ->reject(fn ($s) => in_array([$s->group, $s->name], $kept, true))->pluck('id');
        DB::table('settings')->whereIn('id', $deleted)->delete();

        $repository = new TenantAwareDatabaseSettingsRepository(config('settings.repositories.database'));
        $tenant = Tenant::query()->with('theme')->findOrFail($target->id);
        $inherited = [];
        $created = 0;
        foreach ($settings as $setting) {
            $key = [$setting['group'], $setting['name']];
            if (! in_array($key[0], DashboardPackage::SETTINGS_GROUPS, true) || in_array($key, $kept, true)) {
                continue;
            }

            $payload = $setting['payload'];
            $where = implode('.', $key);
            if (in_array($key, DashboardPackage::GROUP_SETTINGS, true)) {
                $old = json_decode($payload, true);
                $payload = json_encode($old === null ? null : $this->newId('category_groups', $old, $where));
            } elseif (in_array($key, MediaLibrary::SETTINGS, true)) {
                $payload = json_encode($this->mapMedia(json_decode($payload, true), $where), JSON_UNESCAPED_SLASHES);
            } elseif (array_key_exists($where, DashboardPackage::FILE_SETTINGS)) {
                // External URLs stay; a local path the package does not carry is cleared, so a setting never points at a foreign file.
                $payload = json_encode(DashboardPackage::mapSettingFiles($key[0], $key[1], json_decode($payload, true),
                    fn (string $file) => preg_match('#^https?://#i', $file) ? $file : ($this->paths[MediaLibrary::normalizePath($file)] ?? null)),
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }

            // A value the target inherits anyway stays inherited, so the dashboard keeps following its defaults and theme.
            $inherited[$key[0]] ??= $repository->inheritedPropertiesFor($tenant, $key[0]);
            if (array_key_exists($key[1], $inherited[$key[0]]) && $inherited[$key[0]][$key[1]] === json_decode($payload, true)) {
                continue;
            }

            DB::table('settings')->insert(['group' => $key[0], 'name' => $key[1], 'payload' => $payload, 'locked' => false, 'tenant_id' => $target->id]);
            $created++;
        }
        $report->counts['settings'] = ['deleted' => $deleted->count(), 'created' => $created];
    }

    private function assignTheme(Tenant $target, ?string $slug, DashboardPackageReport $report): void
    {
        if ($slug === null) {
            return;
        }

        $theme = Theme::where('slug', $slug)->first();
        if ($theme === null) {
            $report->warnings[] = __('filament.pages.dashboard_transfer.warnings.missing_theme', ['theme' => $slug]);

            return;
        }
        DB::table('tenants')->where('id', $target->id)->update(['theme_id' => $theme->id]);
    }

    /** Maps a media reference (library id or file path) to the target's copy. */
    private function mapMedia(mixed $value, string $where): mixed
    {
        if (MediaLibrary::isId($value)) {
            return $this->newId('curator', $value, $where);
        }

        return is_string($value) && $value !== '' ? ($this->paths[MediaLibrary::normalizePath($value)] ?? $value) : $value;
    }

    private function newId(string $table, mixed $old, string $where): ?int
    {
        $new = is_int($old) || (is_string($old) && ctype_digit($old)) ? ($this->ids[$table][(int) $old] ?? null) : null;
        if ($new === null) {
            $this->report->warnings[] = __('filament.pages.dashboard_transfer.warnings.dangling_reference', ['reference' => $where, 'id' => (string) json_encode($old)]);
        }

        return $new;
    }

    /** Library files always go to this installation's library disk, whatever the package names. */
    private function disk(): string
    {
        return (string) config('curator.default_disk', 'public');
    }

    /**
     * A new unique name in the dashboard's folder, within the 255 characters of the
     * column, as MediaLibrary::adopt() does.
     */
    private function newPath(string $directory, string $file): string
    {
        $extension = pathinfo($file, PATHINFO_EXTENSION);
        $suffix = $extension === '' ? '' : '.'.$extension;
        // shortcut: each move adds one 9-character prefix, the cut keeps the path within the column.
        $name = mb_strcut(pathinfo($file, PATHINFO_FILENAME), 0, 255 - strlen($directory.'/12345678-'.$suffix));

        return $directory.'/'.Str::lower(Str::random(8)).'-'.$name.$suffix;
    }

    /** @param list<array{string, string}> $written */
    private function writeFile(ZipArchive $zip, string $entry, string $path, array &$written, string $disk): void
    {
        $stream = $zip->getStream($entry);
        $written[] = [$disk, $path];
        // Disks are configured not to throw, so a full disk shows only in the return value.
        if ($stream === false || Storage::disk($disk)->put($path, $stream) !== true) {
            throw new RuntimeException(__('filament.pages.dashboard_transfer.errors.write_failed', ['path' => $path]));
        }
    }

    /** Also after a failed commit, which leaves Laravel's transaction level behind. */
    private function rollBackTo(int $level): void
    {
        while (DB::transactionLevel() > $level) {
            DB::rollBack();
        }
    }

    /** @param list<array{string, string}> $written */
    private function discard(array $written): void
    {
        foreach ($written as [$disk, $path]) {
            Storage::disk($disk)->delete($path);
        }
    }

    private function checkFreeSpace(ZipArchive $zip, DashboardPackageReport $report): void
    {
        $disk = $this->disk();
        if (config("filesystems.disks.{$disk}.driver") !== 'local') {
            return;
        }

        $needed = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $needed += (int) $zip->statIndex($i)['size'];
        }
        $root = (string) config("filesystems.disks.{$disk}.root");
        $free = is_dir($root) ? disk_free_space($root) : false;
        if ($free !== false && $free < $needed) {
            $report->errors[] = __('filament.pages.dashboard_transfer.errors.disk_full', ['needed' => Number::fileSize($needed), 'free' => Number::fileSize((int) $free)]);
        }
    }
}
