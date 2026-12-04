@props(['name', 'label', 'hint' => null])
<div>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    {{ $slot }}
    <div id="{{ $name }}-feedback">
        @if($hint)<p class="hint">{{ $hint }}</p>@endif
        @error($name)<p class="error">{{ $message }}</p>@enderror
    </div>
</div>
