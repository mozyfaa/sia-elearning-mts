<x-layouts.dashboard title="Tambah Tahun Ajaran">
@include('admin.content.errors')
    <x-page-header
        title="Tambah Tahun Ajaran Baru"
        :breadcrumbs="['Master Data' => null, 'Tahun Ajaran' => route('admin.academic-years.index'), 'Tambah' => null]"
    />

    <div class="card max-w-xl">
        <form method="POST" action="{{ route('admin.academic-years.store') }}" class="space-y-6" x-data="{ submitting:false }" @submit="submitting=true">
            @csrf

            <x-form-field name="name" label="Nama Tahun Ajaran" required placeholder="Contoh: 2026/2027" />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="start_date" label="Tanggal Mulai" type="date" required />
                <x-form-field name="end_date" label="Tanggal Selesai" type="date" required />
            </div>

            <div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active') ? 'checked' : '' }} class="rounded border-line text-primary focus:ring-primary">
                    <span class="text-sm font-semibold text-ink">Jadikan Tahun Ajaran Aktif</span>
                </label>
                <p class="help">Jika dicentang, tahun ajaran lain otomatis dinonaktifkan.</p>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('admin.academic-years.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Simpan</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
