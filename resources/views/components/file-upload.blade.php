@props(['name', 'label', 'id' => null, 'accept' => 'image/jpeg,image/png,application/pdf', 'maxSize' => '2 MB', 'formats' => 'JPG, PNG, PDF', 'required' => false, 'currentFile' => null, 'status' => null, 'note' => null])
@php
    $fieldId = $id ?? $name;
@endphp
<div x-data="{ fileName: '' }" {{ $attributes->class(['upload-card rounded-xl border border-line bg-surface p-4']) }}>
    <label for="{{ $fieldId }}" class="label">{{ $label }} @if($required)<span class="text-danger">*</span>@endif</label>
    @if($status)<x-status-badge :status="$status" type="document" />@endif
<div class="mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-line bg-white p-3 focus-within:ring-2 focus-within:ring-primary/30"><label for="{{ $fieldId }}" class="btn-outline cursor-pointer">Pilih Berkas</label><span class="min-w-0 break-all text-sm text-muted" x-text="fileName || 'Belum ada berkas dipilih'"></span><input id="{{ $fieldId }}" name="{{ $name }}" type="file" accept="{{ $accept }}" @required($required) @change="fileName = $event.target.files[0]?.name || ''" class="sr-only" aria-describedby="{{ $fieldId }}-help"></div>

    <p id="{{ $fieldId }}-help" class="help">Format: {{ $formats }}. Maksimal {{ $maxSize }}.</p>
    @if($currentFile)<p class="help">Tersimpan: {{ basename($currentFile) }}</p>@endif
    @if($note)<p class="error-text">Catatan: {{ $note }}</p>@endif
    @error($name)<p class="error-text">{{ $message }}</p>@enderror
</div>
