<x-layouts.dashboard title="Tambah Jalur PPDB">
@include('admin.content.errors')
    <x-page-header
        title="Tambah Jalur Pendaftaran"
        :breadcrumbs="['Master Data' => null, 'Jalur PPDB' => route('admin.ppdb-tracks.index'), 'Tambah' => null]"
    />

    <div class="card max-w-xl">
        <form method="POST" action="{{ route('admin.ppdb-tracks.store') }}" class="space-y-6" x-data="{ submitting:false }" @submit="submitting=true">
            @csrf

            <x-form-field name="name" label="Nama Jalur Pendaftaran" required placeholder="Contoh: Jalur Prestasi Tahfidz" />

            <x-form-field name="code" label="Kode Singkat (Huruf Kapital Unik)" required placeholder="Contoh: PRS" help="Maksimal 10 karakter. Digunakan pada laporan dan filter." />

            <div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="requires_kip" value="1" {{ old('requires_kip') ? 'checked' : '' }} class="rounded border-line text-primary focus:ring-primary">
                    <span class="text-sm font-semibold text-ink">Wajib Mengunggah Kartu KIP / PKH (Afirmasi)</span>
                </label>
                <p class="help">Jika dicentang, calon siswa jalur ini wajib melampirkan berkas KIP sebelum dapat mengirim verifikasi.</p>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('admin.ppdb-tracks.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Simpan Jalur</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
