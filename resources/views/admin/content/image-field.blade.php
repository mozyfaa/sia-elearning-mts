@php
    $fieldId = $fieldId ?? $name;
    $current = $current ?? null;
    $required = $required ?? false;
@endphp
<div x-data="{ preview: null, fileName: '' }">
    <label for="{{ $fieldId }}" class="label">{{ $label }} @if($required)<span class="text-danger">*</span>@endif</label>
    @if($current)<img src="{{ asset('storage/'.$current) }}" alt="{{ $label }} saat ini" loading="lazy" class="mb-3 h-32 w-full rounded-lg bg-surface object-contain">@endif
    <img x-cloak x-show="preview" :src="preview" alt="Pratinjau gambar baru" class="mb-3 h-32 w-full rounded-lg bg-surface object-contain">
    <div class="flex flex-wrap items-center gap-3 rounded-lg border border-line p-3 focus-within:ring-2 focus-within:ring-primary/30">
        <label for="{{ $fieldId }}" class="btn-outline cursor-pointer"><x-icon name="arrow-up-tray" />Pilih Gambar</label>
        <span class="min-w-0 break-all text-sm text-muted" x-text="fileName || 'Belum ada gambar dipilih'"></span>
        <input id="{{ $fieldId }}" type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" @required($required) class="sr-only" @change="if (preview) URL.revokeObjectURL(preview); fileName = $event.target.files[0]?.name || ''; preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" aria-describedby="{{ $fieldId }}-help">
    </div>
    <p id="{{ $fieldId }}-help" class="help">JPG, JPEG, PNG, atau WebP. Maksimal 2 MB. {{ $current ? 'Biarkan kosong untuk mempertahankan gambar.' : '' }}</p>
    <x-input-error :messages="$errors->get($name)" />
</div>
