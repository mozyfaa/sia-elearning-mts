<x-layouts.dashboard title="Tahun Ajaran">
@include('admin.content.errors')
    <x-page-header
        title="Master Tahun Ajaran"
        :breadcrumbs="['Master Data' => null, 'Tahun Ajaran' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.academic-years.create') }}" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                <span>Tambah Tahun Ajaran</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @if($academicYears->isEmpty())
        <x-empty-state
            icon="calendar"
            title="Belum Ada Tahun Ajaran"
            description="Tambahkan tahun ajaran baru untuk memulai konfigurasi akademik."
            actionLabel="Tambah Tahun Ajaran"
            :actionUrl="route('admin.academic-years.create')"
        />
    @else
        <div class="card p-0 overflow-hidden">
            <x-data-table :paginator="$academicYears">
                <thead>
                    <tr>
                        <th>Tahun Ajaran</th>
                        <th>Periode</th>
                        <th>Status</th>
                        <th>Rombel</th>
                        <th>Siswa</th>
                        <th class="w-24 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($academicYears as $year)
                        <tr>
                            <td class="font-bold text-ink">
                                {{ $year->name }}
                            </td>
                            <td class="text-xs text-muted">
                                {{ $year->start_date->format('d M Y') }} &mdash; {{ $year->end_date->format('d M Y') }}
                            </td>
                            <td>
                                @if($year->is_active)
                                    <span class="badge badge-success text-xs">Aktif</span>
                                @else
                                    <span class="badge badge-info text-xs">Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="text-xs">{{ $year->classrooms_count }} Kelas</td>
                            <td class="text-xs">{{ $year->students_count }} Siswa</td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.academic-years.edit', $year) }}" class="btn-ghost p-1.5 text-muted hover:text-primary" title="Ubah">
                                        <x-icon name="pencil" class="size-4" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.academic-years.destroy', $year) }}" x-data="{ busy:false, submitting:false }" @submit.prevent="$dispatch('open-modal', { name: 'master-confirm', data: $el.id })" x-init="$el.id = 'master-' + Math.random().toString(36).slice(2)" @confirmed.window="if ($event.detail.data === $el.id) { busy=true; submitting=true; HTMLFormElement.prototype.submit.call($el) }">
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
