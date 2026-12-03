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

    <section class="card mb-6" aria-labelledby="tariff-filter-title">
        <h2 id="tariff-filter-title" class="text-lg font-semibold">Filter Tarif SPP</h2>
        <p class="help mb-5">Pilih tahun ajaran, gelombang, dan jalur. Default menampilkan semua gelombang dan jalur pada tahun ajaran aktif, atau tahun terbaru bila belum ada yang aktif.</p>
        <form method="GET" action="{{ route('admin.spp-tariffs.index') }}">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div><label for="ui-academic_year_id" class="label">Pilih Tahun Ajaran</label>
                    <select id="ui-academic_year_id" name="academic_year_id" class="input" onchange="this.form.elements.wave_id.value = ''; this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()">
                    @forelse($academicYears as $year)<option value="{{ $year->id }}" @selected($selectedYearId == $year->id)>{{ $year->name }}{{ $year->is_active ? ' (Aktif)' : '' }}</option>@empty<option value="">Belum ada tahun ajaran</option>@endforelse
                    </select>
                </div>
                <div><label for="ui-wave_id" class="label">Gelombang</label>
                    <select id="ui-wave_id" name="wave_id" class="input"><option value="">Semua Gelombang</option>@foreach($waves as $wave)<option value="{{ $wave->id }}" @selected($selectedWaveId == $wave->id)>{{ $wave->name }}</option>@endforeach</select>
                </div>
                <div><label for="ui-track_id" class="label">Jalur</label>
                    <select id="ui-track_id" name="track_id" class="input"><option value="">Semua Jalur</option>@foreach($tracks as $track)<option value="{{ $track->id }}" @selected($selectedTrackId == $track->id)>{{ $track->name }}</option>@endforeach</select>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                <a href="{{ route('admin.spp-tariffs.index') }}" class="btn-ghost">Reset</a>
                <button type="submit" class="btn-primary">Terapkan Filter</button>
            </div>
        </form>
    </section>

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
                <table class="table">
                    <thead class="bg-surface text-muted uppercase border-b border-line">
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
                            <tr class="hover:bg-surface/50">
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
