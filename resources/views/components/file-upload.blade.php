@props(['name', 'label', 'accept' => 'image/jpeg,image/png,application/pdf', 'maxSize' => '2 MB', 'formats' => 'JPG, PNG, PDF', 'required' => false, 'currentFile' => null, 'status' => null, 'note' => null])
<div x-data="{ fileName: '' }" {{ $attributes->class(['rounded-xl border border-line bg-surface p-4']) }}>
    <label for="{{ $name }}" class="label">{{ $label }} @if($required)<span class="text-danger">*</span>@endif</label>
    @if($status)<x-status-badge :status="$status" type="document" />@endif
    <input id="{{ $name }}" name="{{ $name }}" type="file" accept="{{ $accept }}" @required($required) @change="fileName = $event.target.files[0]?.name || ''" class="input mt-3 file:mr-3 file:rounded-lg file:border-0 file:bg-secondary file:px-3 file:py-2 file:font-semibold file:text-primary" aria-describedby="{{ $name }}-help">
    <p class="help" x-text="fileName"></p>
    <p id="{{ $name }}-help" class="help">Format: {{ $formats }}. Maksimal {{ $maxSize }}.</p>
    @if($currentFile)<p class="help">Tersimpan: {{ basename($currentFile) }}</p>@endif
    @if($note)<p class="error-text">Catatan: {{ $note }}</p>@endif
    @error($name)<p class="error-text">{{ $message }}</p>@enderror
</div>
