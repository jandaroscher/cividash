{{--
SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG

SPDX-License-Identifier: EUPL-1.2+
--}}

<x-filament-panels::page>
    <form>
        {{ $this->form }}

        <div class="fi-form-actions mt-6 flex flex-wrap items-center gap-3">
            <x-filament::button wire:click="dryRun" wire:loading.attr="disabled" color="gray" icon="heroicon-o-eye">
                {{ __('filament.pages.dashboard_transfer.import.dry_run') }}
            </x-filament::button>

            <x-filament::button
                wire:click="commitImport"
                wire:loading.attr="disabled"
                color="danger"
                icon="heroicon-o-check"
                wire:confirm="{{ __('filament.pages.dashboard_transfer.import.commit_confirm') }}"
            >
                {{ __('filament.pages.dashboard_transfer.import.commit') }}
            </x-filament::button>
        </div>
    </form>

    @if ($lastReport)
        <x-filament::section
            :heading="__('filament.pages.dashboard_transfer.result.heading', ['mode' => __('filament.pages.data_import.modes.' . $lastMode)])"
            :icon="$lastReport['errors'] === [] ? 'heroicon-o-check-circle' : 'heroicon-o-exclamation-circle'"
            :icon-color="$lastReport['errors'] === [] ? 'success' : 'danger'"
        >
            <div class="space-y-6 text-sm">
                @if ($lastReport['errors'] !== [])
                    <div>
                        <h3 class="mb-2 font-semibold text-danger-600 dark:text-danger-400">{{ __('filament.pages.dashboard_transfer.result.errors_heading') }}</h3>
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($lastReport['errors'] as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($lastReport['warnings'] !== [])
                    <div>
                        <h3 class="mb-2 font-semibold text-warning-600 dark:text-warning-400">{{ __('filament.pages.dashboard_transfer.result.warnings_heading') }}</h3>
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($lastReport['warnings'] as $warning)
                                <li>{{ $warning }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($lastReport['counts'] !== [])
                    <div class="overflow-hidden rounded-lg ring-1 ring-gray-950/5 dark:ring-white/10">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-white/10">
                            <thead class="bg-gray-50 dark:bg-white/5">
                                <tr>
                                    <th scope="col" class="px-4 py-2.5 text-left font-semibold">{{ __('filament.pages.dashboard_transfer.result.table') }}</th>
                                    <th scope="col" class="px-4 py-2.5 text-right font-semibold">{{ __('filament.pages.dashboard_transfer.result.deleted') }}</th>
                                    <th scope="col" class="px-4 py-2.5 text-right font-semibold">{{ __('filament.pages.dashboard_transfer.result.created') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                @foreach ($lastReport['counts'] as $table => $count)
                                    <tr>
                                        <td class="px-4 py-2 font-mono">{{ $table }}</td>
                                        <td class="px-4 py-2 text-right tabular-nums">{{ $count['deleted'] }}</td>
                                        <td class="px-4 py-2 text-right tabular-nums">{{ $count['created'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
