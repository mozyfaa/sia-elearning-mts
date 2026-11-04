<x-layouts.dashboard title="Gelombang PPDB">
@include('admin.content.errors')
<form method="GET" class="card mb-6 flex flex-wrap gap-3"><label class="label" for="year-filter">Tahun Ajaran</label><select id="year-filter" name="academic_year_id" class="input"><option value="">Semua Tahun Ajaran</option>@foreach($academicYears as $year)<option value="{{ $year->id }}" @selected(request('academic_year_id')==$year->id)>{{ $year->name }}</option>@endforeach</select><button class="btn-primary">Filter</button></form>
    <x-page-header
        title="Master Gelombang PPDB"
        :breadcrumbs="['Master Data' => null, 'Gelombang PPDB' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.ppdb-waves.create') }}" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                <span>Tambah Gelombang</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @if($waves->isEmpty())
        <x-empty-state
            icon="clock"
            title="Belum Ada Gelombang"
            description="Tambahkan gelombang pendaftaran untuk membuka PPDB online."
            actionLabel="Tambah Gelombang"
            :actionUrl="route('admin.ppdb-waves.create')"
        />
    @else
        <div class="card p-0 overflow-hidden">
            <x-data-table :paginator="$waves">
                <thead>
                    <tr>
                        <th>Nama Gelombang</th>
                        <th>Tahun Ajaran</th>
                        <th>Periode Pendaftaran</th>
                        <th>Status</th>
                        <th>Pendaftar</th>
                        <th class="w-24 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($waves as $wave)
                        <tr>
                            <td class="font-bold text-ink">
                                {{ $wave->name }}
                            </td>
                            <td class="text-xs text-muted">
                                {{ $wave->academicYear->name }}
                            </td>
                            <td class="text-xs text-muted">
                                {{ $wave->start_date->format('d M Y') }} &mdash; {{ $wave->end_date->format('d M Y') }}
                            </td>
                            <td>
                                @if($wave->is_active)
                                    <span class="badge badge-success text-xs">Aktif</span>
                                @else
                                    <span class="badge badge-info text-xs">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-xs font-semibold text-primary">
                                {{ $wave->registrations_count }} Calon Santri
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.ppdb-waves.edit', $wave) }}" class="btn-ghost p-1.5 text-muted hover:text-primary" title="Ubah">
                                        <x-icon name="pencil" class="size-4" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.ppdb-waves.destroy', $wave) }}" x-data="{ busy:false, submitting:false }" @submit.prevent="$dispatch('open-modal', { name: 'master-confirm', data: $el.id })" x-init="$el.id = 'master-' + Math.random().toString(36).slice(2)" @confirmed.window="if ($event.detail.data === $el.id) { busy=true; submitting=true; HTMLFormElement.prototype.submit.call($el) }">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-ghost p-1.5 text-danger hover:bg-danger-soft" title="Hapus">
                                            <x-icon name="trash" class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        </div>
    @endif
<x-confirm-modal name="master-confirm" title="Konfirmasi Tindakan" message="Anda yakin ingin melanjutkan? Data yang masih digunakan akan dilindungi oleh sistem." /></x-layouts.dashboard>
