{{-- Breadcrumb and subfolders of the open folder above the media table. --}}
<div class="flex flex-col gap-y-4">
    <x-filament::breadcrumbs :breadcrumbs="$breadcrumbs" />

    @if ($folders->isNotEmpty())
        <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($folders->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $folder)
                <li>
                    <a
                        href="{{ \App\Filament\Media\ListMedia::getUrl(['folder' => $folder->getKey()]) }}"
                        class="flex items-center gap-x-3 rounded-xl bg-white px-4 py-3 text-sm font-medium text-gray-950 shadow-sm ring-1 ring-gray-950/5 transition hover:bg-gray-50 dark:bg-gray-900 dark:text-white dark:ring-white/10 dark:hover:bg-white/5"
                    >
                        <x-filament::icon icon="heroicon-o-folder" class="h-5 w-5 shrink-0 text-gray-400 dark:text-gray-500" />
                        <span class="truncate">{{ $folder->name }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
