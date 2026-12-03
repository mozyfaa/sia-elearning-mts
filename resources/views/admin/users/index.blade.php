<x-layouts.dashboard title="Manajemen Pengguna">
@include('admin.content.errors')
    <x-page-header
        title="Manajemen Akun Pengguna"
        :breadcrumbs="['Pengguna' => null, 'Akun' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.users.create') }}" class="btn-primary">
                <x-icon name="user-plus" class="size-4" />
                <span>Tambah Akun Baru</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Filter Card -->
    <div class="card p-4 mb-6">
        <form x-data="{ submitting: false }" @submit="submitting = true" method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <input id="ui-search" aria-label="Cari nama atau email"
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama atau email..."
                    class="input text-xs"
                >
            </div>
            <div>
                <label for="ui-role" class="label">Role</label>
                <select id="ui-role" aria-label="Role" name="role" class="input text-xs">
                    <option value="">Semua Role</option>
                    <option value="superadmin" {{ $role === 'superadmin' ? 'selected' : '' }}>Superadmin</option>
                    <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Admin TU</option>
                    <option value="guru" {{ $role === 'guru' ? 'selected' : '' }}>Guru</option>
                    <option value="siswa" {{ $role === 'siswa' ? 'selected' : '' }}>Siswa</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary text-xs py-2">
                    <x-icon name="magnifying-glass" class="size-4" />
                    <span>Filter</span>
                </button>
                @if($search || $role)
                    <a href="{{ route('admin.users.index') }}" class="btn-ghost text-xs py-2">
                        Reset
                    </a>
                @endif
            </div>
        <div><label for="ui-active" class="label">Status Akun</label><select id="ui-active" aria-label="Status Akun" name="active" class="input"><option value="">Semua Status</option><option value="1" @selected(request("active")==="1")>Aktif</option><option value="0" @selected(request("active")==="0")>Nonaktif</option></select></div></form>
    </div>

    <!-- Data Table -->
    <div class="card p-0 overflow-hidden">
        <x-data-table :paginator="$users">
            <thead>
                <tr>
                    <th>Nama Pengguna</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Terdaftar Sejak</th>
                    <th class="w-24 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td class="font-bold text-ink">
                            {{ $u->name }}
                        </td>
                        <td class="text-xs text-muted">
                            {{ $u->email }}
                        </td>
                        <td>
                            @if($u->role === \App\Enums\UserRole::SUPERADMIN)
                                <span class="badge badge-gold">Superadmin</span>
                            @elseif($u->role === \App\Enums\UserRole::ADMIN)
                                <span class="badge badge-info">Admin TU</span>
                            @elseif($u->role === \App\Enums\UserRole::GURU)
                                <span class="badge badge-success">Guru</span>
                            @else
                                <span class="badge bg-slate-100 text-slate-700">Siswa</span>
                            @endif
                        </td>
                        <td>
                            @if($u->is_active)
                                <span class="badge badge-success text-[10px]">Aktif</span>
                            @else
                                <span class="badge badge-danger text-[10px]">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-xs text-muted">
                            {{ $u->created_at->format('d M Y') }}
                        </td>
                        <td class="text-right">
                            <div class="inline-flex items-center gap-1">
                                <a href="{{ route('admin.users.edit', $u) }}" class="btn-ghost p-1.5 text-muted hover:text-primary" title="Ubah">
                                    <x-icon name="pencil" class="size-4" />
                                </a>
                                @if($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" x-data="{ busy:false, submitting:false }" @submit.prevent="$dispatch('open-modal', { name: 'master-confirm', data: $el.id })" x-init="$el.id = 'master-' + Math.random().toString(36).slice(2)" @confirmed.window="if ($event.detail.data === $el.id) { busy=true; submitting=true; HTMLFormElement.prototype.submit.call($el) }">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-ghost p-1.5 text-danger hover:bg-danger-soft" title="Hapus">
                                            <x-icon name="trash" class="size-4" />
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-data-table>
    </div>
<x-confirm-modal name="master-confirm" title="Konfirmasi Tindakan" message="Anda yakin ingin melanjutkan? Data yang masih digunakan akan dilindungi oleh sistem." /></x-layouts.dashboard>
