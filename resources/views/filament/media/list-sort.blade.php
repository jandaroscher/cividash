{{-- The grid's sort selects for the list layout: column and direction, bound to the table sort like Filament's own. --}}
<div x-data="filamentTableSort" class="fi-ta-sorting-settings flex flex-wrap gap-3">
    <label>
        <x-filament::input.wrapper :prefix="__('filament-tables::table.sorting.fields.column.label')">
            <x-filament::input.select x-model="column">
                @foreach ($columns as $name => $label)
                    <option value="{{ $name }}">{{ $label }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </label>

    <label>
        <span class="sr-only">{{ __('filament-tables::table.sorting.fields.direction.label') }}</span>
        <x-filament::input.wrapper>
            <x-filament::input.select x-model="direction">
                <option value="asc">{{ __('filament-tables::table.sorting.fields.direction.options.asc') }}</option>
                <option value="desc">{{ __('filament-tables::table.sorting.fields.direction.options.desc') }}</option>
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </label>
</div>
