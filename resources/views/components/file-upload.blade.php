@props([
    'name',
    'label',
    'accept' => 'image/jpeg,image/png,application/pdf',
    'maxSize' => '2 MB',
    'formats' => 'JPG, PNG, PDF',
    'required' => false,
    'currentFile' => null,
    'status' => null, // PpdbDocumentStatus or string
    'note' => null,
])

<div x-data="{ fileName: '', hasFile: false }" class="rounded-xl border border-line bg-surface p-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2">
        <label for="{{ $name }}" class="label mb-0 font-semibold text-ink">
            {{ $label }}
            @if($required) <span class="text-danger">*</span> @endif
        </label>

        @if($status)
            <x-status-badge :status="$status" type="document" />
        @endif
    </div>

    <div class="mt-2 flex items-center gap-3">
        <label
            for="{{ $name }}"
            class="btn-outline cursor-pointer text-xs py-2 px-3 shrink-0"
        >
            <x-icon name="arrow-up-tray" class="size-4" />
            <span>Pilih Berkas</span>
            <input
                type="file"
                name="{{ $name }}"
                id="{{ $name }}"
                accept="{{ $accept }}"
                @change="
                    if ($event.target.files.length > 0) {
                        fileName = $event.target.files[0].name;
                        hasFile = true;
                    }
                "
                class="sr-only"
            >
        </label>

        <div class="flex-1 truncate text-xs text-muted">
            <template x-if="hasFile">
                <span class="font-semibold text-primary" x-text="fileName"></span>
            </template>
            <template x-if="!hasFile">
                <span>
                    @if($currentFile)
                        <span class="text-slate-600 font-medium">Tersimpan: {{ basename($currentFile) }}</span>
                    @else
                        Belum ada berkas dipilih (Maks. {{ $maxSize }}, format: {{ $formats }})
                    @endif
                </span>
            </template>
        </div>
    </div>

    @if($note)
        <div class="mt-2 text-xs text-danger flex items-start gap-1">
            <x-icon name="exclamation-triangle" class="size-3.5 shrink-0 mt-0.5" />
            <span>Catatan: {{ $note }}</span>
        </div>
    @endif

    @error($name)
        <p class="error-text text-xs mt-1">{{ $message }}</p>
    @enderror
</div>
