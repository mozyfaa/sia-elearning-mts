@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'help' => null, 'placeholder' => null, 'disabled' => false])
@php
    $id = $attributes->get('id', $name);
    $described = trim(($help ? $id.'-help ' : '').($errors->has($name) ? $id.'-error' : ''));
    $control = $attributes->except(['id'])->class(['input', 'input-error' => $errors->has($name)])->merge(['aria-invalid' => $errors->has($name) ? 'true' : 'false', 'aria-describedby' => $described ?: null]);
@endphp
<div>
    <label for="{{ $id }}" class="label">{{ $label }} @if($required)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @required($required) @disabled($disabled) placeholder="{{ $placeholder }}" {{ $control }}>{{ old($name, $value) }}</textarea>
    @elseif($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @required($required) @disabled($disabled) {{ $control }}>{{ $slot }}</select>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ in_array($type, ['password','file']) ? '' : old($name, $value) }}" @required($required) @disabled($disabled) placeholder="{{ $placeholder }}" {{ $control }}>
    @endif
    @if($help)<p id="{{ $id }}-help" class="help">{{ $help }}</p>@endif
    @error($name)<p id="{{ $id }}-error" class="error-text">{{ $message }}</p>@enderror
</div>
