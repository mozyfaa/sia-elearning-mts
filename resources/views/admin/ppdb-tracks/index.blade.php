<x-layouts.dashboard title="Jalur PPDB">
@include('admin.content.errors')
    <x-page-header
        title="Master Jalur Pendaftaran PPDB"
        :breadcrumbs="['Master Data' => null, 'Jalur PPDB' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.ppdb-tracks.create') }}" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                <span>Tambah Jalur Baru</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @if($tracks->isEmpty())
        <x-empty-state
            icon="folder"
            title="Belum Ada Jalur"
            description="Tambahkan jalur pendaftaran seperti Reguler, Prestasi, atau Afirmasi."
            actionLabel="Tambah Jalur"
            :actionUrl="route('admin.ppdb-tracks.create')"
        />
    @else
        <div class="card p-0 overflow-hidden max-w-4xl">
            <x-data-table>
                <thead>
                    <tr>
                        <th class="w-24">Kode</th>
                        <th>Nama Jalur</th>
                        <th>Syarat Tambahan</th>
                        <th>Pendaftar</th>
                        <th class="w-24 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tracks as $track)
                        <tr>
                            <td class="font-bold text-primary">
                                <span class="badge badge-info">{{ $track->code }}</span>
                            </td>
                            <td class="font-bold text-ink">
                                {{ $track->name }}
                            </td>
                            <td class="text-xs">
                                @if($track->requires_kip)
                                    <span class="badge badge-warning">Wajib Upload KIP / PKH</span>
                                @else
                                    <span class="text-muted">Standar Berkas</span>
                                @endif
                            </td>
                            <td class="text-xs font-semibold text-primary">
                                {{ $track->registrations_count }} Santri
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.ppdb-tracks.edit', $track) }}" class="btn-ghost p-1.5 text-muted hover:text-primary" title="Ubah">
                                        <x-icon name="pencil" class="size-4" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.ppdb-tracks.destroy', $track) }}" x-data="{ busy:false, submitting:false }" @submit.prevent="$dispatch('open-modal', { name: 'master-confirm', data: $el.id })" x-init="$el.id = 'master-' + Math.random().toString(36).slice(2)" @confirmed.window="if ($event.detail.data === $el.id) { busy=true; submitting=true; HTMLFormElement.prototype.submit.call($el) }">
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
<x-confirm-modal name="master-confirm" title="Konfirmasi Tindakan" message="Anda yakin ingin melanjutkan? Data yang masih digunakan akan dilindungi oleh sistem." /><div class="mt-6">{{ $tracks->links() }}</div></x-layouts.dashboard>
