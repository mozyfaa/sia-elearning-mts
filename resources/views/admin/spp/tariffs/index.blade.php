<x-layouts.dashboard title="Matriks Tarif SPP Bulanan">
@include('admin.content.errors')
    <x-page-header
        title="Matriks Tarif SPP Bulanan"
        :breadcrumbs="['Master Data' => null, 'Tarif SPP' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.spp-tariffs.create', ['academic_year_id' => $selectedYearId]) }}" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                <span>Tambah Tarif Baru</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Filter Tahun Ajaran -->
    <div class="card mb-6">
        <form method="GET" action="{{ route('admin.spp-tariffs.index') }}" class="flex flex-wrap items-center gap-4">
            <div class="w-full sm:w-72">
                <label class="form-label text-xs">Pilih Tahun Ajaran</label>
                <select name="academic_year_id" class="form-input text-xs" onchange="this.form.elements.wave_id.value = ''; this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()">
                    @forelse($academicYears as $year)
                        <option value="{{ $year->id }}" {{ $selectedYearId == $year->id ? 'selected' : '' }}>
                            {{ $year->name }} {{ $year->is_active ? '(Aktif)' : '' }}
                        </option>
                    @empty
                        <option value="">Belum ada tahun ajaran</option>
                    @endforelse
                </select>
            </div>
            <div class="mt-4 sm:mt-5 text-xs text-muted">
                Tarif SPP ditentukan berdasarkan kombinasi <strong>Tahun Ajaran</strong>, <strong>Gelombang Pendaftaran</strong>, dan <strong>Jalur PPDB</strong>.
            </div>
        <div><label class="label">Gelombang</label><select name="wave_id" class="input"><option value="">Semua Gelombang</option>@foreach($waves as $wave)<option value="{{ $wave->id }}" @selected($selectedWaveId == $wave->id)>{{ $wave->name }}</option>@endforeach</select></div><div><label class="label">Jalur</label><select name="track_id" class="input"><option value="">Semua Jalur</option>@foreach($tracks as $track)<option value="{{ $track->id }}" @selected($selectedTrackId == $track->id)>{{ $track->name }}</option>@endforeach</select></div><div><a href="{{ route('admin.spp-tariffs.index') }}" class="btn-ghost">Reset</a><button type="submit" class="btn-primary">Terapkan Filter</button></div></form>
    </div>

    @if($tariffs->isEmpty())
        <x-empty-state
            icon="credit-card"
            title="Belum Ada Tarif SPP"
            description="Belum ada besaran tarif SPP yang diatur untuk tahun ajaran yang dipilih."
            actionLabel="Tambah Tarif Pertama"
            :actionUrl="route('admin.spp-tariffs.create', ['academic_year_id' => $selectedYearId])"
        />
    @else
        <div class="card p-0 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-surface-alt text-muted uppercase border-b border-line">
                        <tr>
                            <th class="py-3 px-4">Tahun Ajaran</th>
                            <th class="py-3 px-4">Gelombang PPDB</th>
                            <th class="py-3 px-4">Jalur Pendaftaran</th>
                            <th class="py-3 px-4">Besaran SPP / Bulan</th>
                            <th class="py-3 px-4 w-28 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($tariffs as $tariff)
                            <tr class="hover:bg-surface-alt/50">
                                <td class="py-3 px-4 font-bold text-ink">
                                    {{ $tariff->academicYear->name }}
                                </td>
                                <td class="py-3 px-4 font-semibold text-primary">
                                    {{ $tariff->wave->name }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="badge badge-info">{{ $tariff->track->name }}</span>
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-ink text-sm">
                                    Rp {{ number_format($tariff->amount_per_month, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('admin.spp-tariffs.edit', $tariff) }}" class="btn-ghost p-1.5 text-muted hover:text-primary" title="Ubah Tarif">
                                            <x-icon name="pencil" class="size-4" />
                                        </a>
                                        <form method="POST" action="{{ route('admin.spp-tariffs.destroy', $tariff) }}" x-data="{ busy:false, submitting:false }" @submit.prevent="$dispatch('open-modal', { name: 'master-confirm', data: $el.id })" x-init="$el.id = 'master-' + Math.random().toString(36).slice(2)" @confirmed.window="if ($event.detail.data === $el.id) { busy=true; submitting=true; HTMLFormElement.prototype.submit.call($el) }">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-ghost p-1.5 text-danger hover:bg-danger-soft" title="Hapus Tarif">
                                                <x-icon name="trash" class="size-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
<x-confirm-modal name="master-confirm" title="Konfirmasi Tindakan" message="Anda yakin ingin melanjutkan? Data yang masih digunakan akan dilindungi oleh sistem." /><div class="mt-6">{{ $tariffs->links() }}</div></x-layouts.dashboard>
