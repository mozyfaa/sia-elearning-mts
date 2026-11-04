<x-layouts.dashboard title="Tambah Gelombang PPDB">
@include('admin.content.errors')
    <x-page-header
        title="Tambah Gelombang PPDB Baru"
        :breadcrumbs="['Master Data' => null, 'Gelombang PPDB' => route('admin.ppdb-waves.index'), 'Tambah' => null]"
    />

    <div class="card max-w-xl">
        <form method="POST" action="{{ route('admin.ppdb-waves.store') }}" class="space-y-6" x-data="{ submitting:false }" @submit="submitting=true">
            @csrf

            <x-form-field name="academic_year_id" label="Tahun Ajaran" type="select" required>
                @foreach($academicYears as $ay)
                    <option value="{{ $ay->id }}" {{ old('academic_year_id') == $ay->id || (empty(old('academic_year_id')) && $ay->is_active) ? 'selected' : '' }}>
                        {{ $ay->name }} {{ $ay->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </x-form-field>

            <x-form-field name="name" label="Nama Gelombang" required placeholder="Contoh: Gelombang 1" />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="start_date" label="Tanggal Mulai" type="date" required />
                <x-form-field name="end_date" label="Tanggal Selesai" type="date" required />
            </div>

            <div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded border-line text-primary focus:ring-primary">
                    <span class="text-sm font-semibold text-ink">Gelombang Sedang Dibuka (Aktif)</span>
                </label>
                <p class="help">Gelombang aktif akan dibuka pendaftarannya di portal selama dalam rentang tanggal.</p>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('admin.ppdb-waves.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Simpan Gelombang</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
