<x-layouts.dashboard title="Kuota PPDB">
@include('admin.content.errors')
    <x-page-header
        title="Master Kuota PPDB"
        :breadcrumbs="['Master Data' => null, 'Kuota PPDB' => null]"
    />

    <!-- Filter Gelombang -->
    <div class="card p-4 mb-6">
        <form method="GET" action="{{ route('admin.ppdb-quotas.index') }}" class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
            <label for="ui-wave_id" class="text-xs font-semibold text-ink whitespace-nowrap">Pilih Gelombang:</label>
            <select id="ui-wave_id" aria-label="Pilih Gelombang" name="wave_id" onchange="this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()" class="input text-xs py-1.5 max-w-sm">
                @foreach($waves as $w)
                    <option value="{{ $w->id }}" {{ $selectedWave?->id == $w->id ? 'selected' : '' }}>
                        {{ $w->name }} ({{ $w->academicYear->name }}) {{ $w->is_active ? '- Aktif' : '' }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    @if(!$selectedWave)
        <x-empty-state
            icon="clock"
            title="Belum Ada Gelombang"
            description="Buat gelombang PPDB terlebih dahulu untuk mengatur alokasi kuota penerimaan."
            actionLabel="Buat Gelombang"
            :actionUrl="route('admin.ppdb-waves.create')"
        />
    @else
        <div class="card max-w-2xl p-6">
            <div class="mb-6 border-b border-line pb-4">
                <h3 class="font-bold text-lg text-ink">Alokasi Kuota: {{ $selectedWave->name }}</h3>
                <p class="text-xs text-muted">
                    Tahun Ajaran: {{ $selectedWave->academicYear->name }} &bull; Periode: {{ $selectedWave->start_date->format('d M Y') }} s/d {{ $selectedWave->end_date->format('d M Y') }}
                </p>
            </div>

            <form method="POST" action="{{ route('admin.ppdb-quotas.update') }}" class="space-y-6" x-data="{ submitting:false }" @submit="submitting=true">
                @csrf
                <input type="hidden" name="ppdb_wave_id" value="{{ $selectedWave->id }}">

                <div class="space-y-4">
                    @foreach($tracks as $track)
                        <div class="flex flex-wrap items-center justify-between gap-4 p-4 rounded-xl border border-line bg-surface">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-ink">{{ $track->name }}</span>
                                    <span class="badge badge-info text-xs">{{ $track->code }}</span>
                                </div>
                                <span class="text-xs text-muted">
                                    {{ $track->requires_kip ? 'Jalur Afirmasi (Wajib KIP)' : 'Jalur Terbuka' }}
                                </span>
                            </div>

                            <div class="w-32">
                                <label for="quota-{{ $track->id }}" class="label text-xs">Kuota (Kursi)</label><p class="help">Diterima: {{ $acceptedCounts[$track->id] ?? 0 }} · Sisa: {{ isset($quotas[$track->id]) ? max(0,$quotas[$track->id]-($acceptedCounts[$track->id] ?? 0)) : 'Belum diatur' }}</p>
                                <input
                                    type="number"
                                    id="quota-{{ $track->id }}" name="quotas[{{ $track->id }}]"
                                    value="{{ old('quotas.' . $track->id, $quotas[$track->id] ?? '') }}"
                                    min="0"
                                    max="65535" placeholder="Belum diatur"
                                    class="input text-center font-bold text-primary"
                                    required
                                >
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                    <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary">
                        <x-icon name="check" class="size-4" />
                        <span>Simpan Alokasi Kuota</span>
                    </button>
                </div>
            </form>
        </div>
    @endif
@if(auth()->user()->role === \App\Enums\UserRole::SUPERADMIN)
<div class="mt-6 space-y-3">@foreach($quotaRecords as $record)<form method="POST" action="{{ route('admin.ppdb-quotas.destroy',$record) }}" x-data @submit.prevent="$dispatch('open-modal',{name:'delete-quota',data:$el.id})" x-init="$el.id='quota-'+{{ $record->id }}" @confirmed.window="if($event.detail.data===$el.id) HTMLFormElement.prototype.submit.call($el)">@csrf @method('DELETE')<button class="btn-ghost text-danger">Hapus Kuota {{ $tracks->firstWhere('id',$record->ppdb_track_id)?->name }}</button></form>@endforeach</div>
<x-confirm-modal name="delete-quota" title="Hapus Kuota?" message="Kuota kembali menjadi belum diatur. Kuota dengan pendaftar diterima tidak dapat dihapus." />
@endif
</x-layouts.dashboard>
