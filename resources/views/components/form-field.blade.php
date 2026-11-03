@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'help' => null,
    'placeholder' => null,
    'disabled' => false,
])

<div>
    <label for="{{ $name }}" class="label">
        {{ $label }}
        @if($required)
            <span class="text-danger">*</span>
        @endif
    </label>

    @if($type === 'textarea')
        <textarea
            name="{{ $name }}"
            id="{{ $name }}"
            rows="{{ $attributes->get('rows', 3) }}"
            {{ $disabled ? 'disabled' : '' }}
            placeholder="{{ $placeholder }}"
            {{ $attributes->merge(['class' => 'input ' . ($errors->has($name) ? 'input-error' : '')]) }}
        >{{ old($name, $value) }}</textarea>
    @elseif($type === 'select')
        <select
            name="{{ $name }}"
            id="{{ $name }}"
            {{ $disabled ? 'disabled' : '' }}
            {{ $attributes->merge(['class' => 'input ' . ($errors->has($name) ? 'input-error' : '')]) }}
        >
            {{ $slot }}
        </select>
    @else
        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $name }}"
            value="{{ old($name, $value) }}"
            {{ $disabled ? 'disabled' : '' }}
            placeholder="{{ $placeholder }}"
            {{ $attributes->merge(['class' => 'input ' . ($errors->has($name) ? 'input-error' : '')]) }}
        >
    @endif

    @if($help)
        <p class="help">{{ $help }}</p>
    @endif

    @error($name)
        <p class="error-text">{{ $message }}</p>
    @enderror
</div>
