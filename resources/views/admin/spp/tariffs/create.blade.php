<x-layouts.dashboard title="Tambah Tarif SPP">
@include('admin.content.errors')
    <x-page-header
        title="Tambah Besaran Tarif SPP"
        :breadcrumbs="['Master Data' => null, 'Tarif SPP' => route('admin.spp-tariffs.index'), 'Tambah' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.spp-tariffs.index', ['academic_year_id' => $selectedYearId]) }}" class="btn-secondary">
                <x-icon name="arrow-left" class="size-4" />
                <span>Kembali</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="max-w-2xl">
        <form method="POST" action="{{ route('admin.spp-tariffs.store') }}" class="card space-y-5" x-data="{ submitting:false }" @submit="submitting=true">
            @csrf

            <div>
                <label for="ui-academic_year_id" class="label text-xs">Tahun Ajaran <span class="text-danger">*</span></label>
                <select id="ui-academic_year_id" aria-label="Tahun Ajaran" name="academic_year_id" class="input text-xs" required>
                    @foreach($academicYears as $year)
                        <option value="{{ $year->id }}" {{ old('academic_year_id', $selectedYearId) == $year->id ? 'selected' : '' }}>
                            {{ $year->name }} {{ $year->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('academic_year_id') <p class="error-text text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ui-ppdb_wave_id" class="label text-xs">Gelombang PPDB <span class="text-danger">*</span></label>
                <select id="ui-ppdb_wave_id" aria-label="Gelombang PPDB" name="ppdb_wave_id" class="input text-xs" required>
                    <option value="">-- Pilih Gelombang --</option>
                    @foreach($waves as $wave)
                        <option value="{{ $wave->id }}" {{ old('ppdb_wave_id') == $wave->id ? 'selected' : '' }}>
                            {{ $wave->name }}
                        </option>
                    @endforeach
                </select>
                @error('ppdb_wave_id') <p class="error-text text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ui-ppdb_track_id" class="label text-xs">Jalur Pendaftaran <span class="text-danger">*</span></label>
                <select id="ui-ppdb_track_id" aria-label="Jalur Pendaftaran" name="ppdb_track_id" class="input text-xs" required>
                    <option value="">-- Pilih Jalur --</option>
                    @foreach($tracks as $track)
                        <option value="{{ $track->id }}" {{ old('ppdb_track_id') == $track->id ? 'selected' : '' }}>
                            {{ $track->name }}
                        </option>
                    @endforeach
                </select>
                @error('ppdb_track_id') <p class="error-text text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label text-xs">Nominal SPP per Bulan (Rp) <span class="text-danger">*</span></label>
                <input id="ui-amount_per_month" aria-label="Nominal per Bulan (Rp)" type="number" name="amount_per_month" value="{{ old('amount_per_month', 150000) }}" min="0" step="5000" class="input text-xs" placeholder="Contoh: 150000" required>
                <p class="text-[11px] text-muted mt-1">Masukkan angka tanpa titik atau koma.</p>
                @error('amount_per_month') <p class="error-text text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="pt-4 border-t border-line flex items-center justify-end gap-3">
                <a href="{{ route('admin.spp-tariffs.index', ['academic_year_id' => $selectedYearId]) }}" class="btn-ghost text-xs">Batal</a>
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary text-xs">
                    <x-icon name="check" class="size-4" />
                    <span>Simpan Tarif</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
