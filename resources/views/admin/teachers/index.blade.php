<x-layouts.dashboard title="Data Guru & Tenaga Pendidik">
@include('admin.content.errors')
    <x-page-header
        title="Data Dewan Guru & Tenaga Pendidik"
        :breadcrumbs="['Pengguna' => null, 'Data Guru' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.teachers.create') }}" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                <span>Tambah Guru Baru</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @if($teachers->isEmpty())
        <x-empty-state
            icon="users"
            title="Belum Ada Data Guru"
            description="Tambahkan data dewan guru dan asatidz madrasah."
            actionLabel="Tambah Guru"
            :actionUrl="route('admin.teachers.create')"
        />
    @else
        <div class="card p-0 overflow-hidden">
            <x-data-table :paginator="$teachers">
                <thead>
                    <tr>
                        <th class="w-16">Foto</th>
                        <th>Nama & NIP</th>
                        <th>Mata Pelajaran</th>
                        <th>Jabatan / Tugas</th>
                        <th>Wali Kelas</th>
                        <th>Tampil Profil</th>
                        <th class="w-24 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($teachers as $teacher)
                        <tr>
                            <td>
                                @if($teacher->photo && file_exists(public_path('storage/' . $teacher->photo)))
                                    <img src="{{ asset('storage/' . $teacher->photo) }}" alt="" class="size-10 rounded-full object-cover border border-line">
                                @else
                                    <div class="size-10 rounded-full bg-secondary text-primary font-bold flex items-center justify-center text-xs">
                                        {{ substr($teacher->user->name, 0, 2) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="font-bold text-ink">{{ $teacher->user->name }}</div>
                                <div class="text-xs text-muted">{{ $teacher->nip ?? 'NIP: -' }} &bull; {{ $teacher->user->email }}</div>
                            </td>
                            <td class="text-xs font-semibold text-primary">
                                {{ $teacher->subject }}
                            </td>
                            <td class="text-xs text-ink">
                                {{ $teacher->position ?? '-' }}
                            </td>
                            <td class="text-xs">
                                @if($teacher->classroom)
                                    <span class="badge badge-success">Wali Kelas {{ $teacher->classroom->name }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if($teacher->show_on_profile)
                                    <span class="badge badge-success text-[10px]">Ya</span>
                                @else
                                    <span class="badge badge-info text-[10px]">Tidak</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.teachers.edit', $teacher) }}" class="btn-ghost p-1.5 text-muted hover:text-primary" title="Ubah">
                                        <x-icon name="pencil" class="size-4" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" x-data="{ busy:false }" @submit.prevent="$dispatch('open-modal', { name: 'master-confirm', data: $el.id })" x-init="$el.id = 'master-' + Math.random().toString(36).slice(2)" @confirmed.window="if ($event.detail.data === $el.id) { busy=true; HTMLFormElement.prototype.submit.call($el) }">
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
<x-confirm-modal name="master-confirm" title="Konfirmasi Tindakan" message="Anda yakin ingin melanjutkan? Data yang masih digunakan akan dilindungi oleh sistem." /></x-layouts.dashboard>
