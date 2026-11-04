<x-layouts.dashboard title="Ubah Jalur PPDB">
@include('admin.content.errors')
    <x-page-header
        title="Ubah Jalur Pendaftaran"
        :breadcrumbs="['Master Data' => null, 'Jalur PPDB' => route('admin.ppdb-tracks.index'), 'Ubah' => null]"
    />

    <div class="card max-w-xl">
        <form method="POST" action="{{ route('admin.ppdb-tracks.update', $ppdbTrack) }}" class="space-y-6" x-data="{ submitting:false }" @submit="submitting=true">
            @csrf
            @method('PUT')

            <x-form-field name="name" label="Nama Jalur Pendaftaran" :value="$ppdbTrack->name" required />

            <x-form-field name="code" label="Kode Singkat (Huruf Kapital Unik)" :value="$ppdbTrack->code" required />

            <div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="requires_kip" value="1" {{ old('requires_kip', $ppdbTrack->requires_kip) ? 'checked' : '' }} class="rounded border-line text-primary focus:ring-primary">
                    <span class="text-sm font-semibold text-ink">Wajib Mengunggah Kartu KIP / PKH (Afirmasi)</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('admin.ppdb-tracks.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Perbarui Jalur</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
