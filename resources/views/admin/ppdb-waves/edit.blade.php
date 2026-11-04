<x-layouts.dashboard title="Ubah Gelombang PPDB">
@include('admin.content.errors')
    <x-page-header
        title="Ubah Gelombang PPDB"
        :breadcrumbs="['Master Data' => null, 'Gelombang PPDB' => route('admin.ppdb-waves.index'), 'Ubah' => null]"
    />

    <div class="card max-w-xl">
        <form method="POST" action="{{ route('admin.ppdb-waves.update', $ppdbWave) }}" class="space-y-6" x-data="{ submitting:false }" @submit="submitting=true">
            @csrf
            @method('PUT')

            <x-form-field name="academic_year_id" label="Tahun Ajaran" type="select" required>
                @foreach($academicYears as $ay)
                    <option value="{{ $ay->id }}" {{ old('academic_year_id', $ppdbWave->academic_year_id) == $ay->id ? 'selected' : '' }}>
                        {{ $ay->name }} {{ $ay->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </x-form-field>

            <x-form-field name="name" label="Nama Gelombang" :value="$ppdbWave->name" required />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="start_date" label="Tanggal Mulai" type="date" :value="$ppdbWave->start_date->format('Y-m-d')" required />
                <x-form-field name="end_date" label="Tanggal Selesai" type="date" :value="$ppdbWave->end_date->format('Y-m-d')" required />
            </div>

            <div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $ppdbWave->is_active) ? 'checked' : '' }} class="rounded border-line text-primary focus:ring-primary">
                    <span class="text-sm font-semibold text-ink">Gelombang Sedang Dibuka (Aktif)</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('admin.ppdb-waves.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Perbarui Gelombang</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
