@props(['name', 'label', 'options', 'selected' => ''])
@php($selectedLabel = $options[$selected] ?? null)
<details class="filter-menu" data-filter-menu>
    <summary @class(['filter-menu-trigger', 'filter-menu-active' => $selected !== ''])>
        <span class="filter-menu-copy"><span class="filter-menu-label">{{ $label }}</span><span class="filter-menu-value">{{ $selectedLabel ?? 'Semua' }}</span></span>
        <x-icon name="chevron-down" class="size-5" />
    </summary>
    <div class="filter-menu-options" role="group" aria-label="{{ $label }}" aria-describedby="filter-help">
        <label class="filter-choice"><input type="radio" name="{{ $name }}" value="" @checked($selected === '') data-filter-auto><span>Semua</span></label>
        @foreach($options as $value => $optionLabel)
            <label class="filter-choice"><input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($selected === (string) $value) data-filter-auto><span>{{ $optionLabel }}</span></label>
        @endforeach
    </div>
</details>
