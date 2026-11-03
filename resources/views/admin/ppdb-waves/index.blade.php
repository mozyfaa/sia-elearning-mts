<x-layouts.dashboard title="Gelombang PPDB">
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
                                    <form method="POST" action="{{ route('admin.ppdb-waves.destroy', $wave) }}" onsubmit="return confirm('Hapus gelombang ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost p-1.5 text-danger hover:bg-danger-soft" title="Hapus">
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
</x-layouts.dashboard>
