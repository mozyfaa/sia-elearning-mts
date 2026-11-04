<x-layouts.dashboard title="Ubah Akun Pengguna">
@include('admin.content.errors')
    <x-page-header
        title="Ubah Akun Pengguna"
        :breadcrumbs="['Pengguna' => null, 'Akun' => route('admin.users.index'), 'Ubah' => null]"
    />

    <div class="card max-w-xl">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6" x-data="{ submitting:false }" @submit="submitting=true">
            @csrf
            @method('PUT')

            <x-form-field name="name" label="Nama Lengkap" :value="$user->name" required />

            <x-form-field name="email" label="Alamat Email" type="email" :value="$user->email" required />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="password" label="Ganti Kata Sandi (Opsional)" type="password" help="Biarkan kosong jika tidak ingin mengganti sandi." />
                <x-form-field name="password_confirmation" label="Konfirmasi Kata Sandi" type="password" />
            </div>

            <x-form-field name="role" label="Peran / Hak Akses (Role)" type="select" required>
                <option value="admin" {{ old('role', $user->role->value) === 'admin' ? 'selected' : '' }}>Admin (Tata Usaha)</option>
                <option value="superadmin" {{ old('role', $user->role->value) === 'superadmin' ? 'selected' : '' }}>Superadmin</option>
                <option value="guru" {{ old('role', $user->role->value) === 'guru' ? 'selected' : '' }}>Guru</option>
                <option value="siswa" {{ old('role', $user->role->value) === 'siswa' ? 'selected' : '' }}>Siswa</option>
            </x-form-field>

            <div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active) ? 'checked' : '' }} class="rounded border-line text-primary focus:ring-primary">
                    <span class="text-sm font-semibold text-ink">Akun Aktif (Dapat Login)</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('admin.users.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Perbarui Akun</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
