<x-layouts.dashboard title="Tambah Akun Pengguna">
@include('admin.content.errors')
    <x-page-header
        title="Tambah Akun Pengguna Baru"
        :breadcrumbs="['Pengguna' => null, 'Akun' => route('admin.users.index'), 'Tambah' => null]"
    />

    <div class="card max-w-xl">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-6" x-data="{ submitting:false }" @submit="submitting=true">
            @csrf

            <x-form-field name="name" label="Nama Lengkap" required placeholder="Nama personil / pengguna" />

            <x-form-field name="email" label="Alamat Email (Untuk Login)" type="email" required placeholder="user@mts.com" />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="password" label="Kata Sandi" type="password" required />
                <x-form-field name="password_confirmation" label="Konfirmasi Kata Sandi" type="password" required />
            </div>

            <x-form-field name="role" label="Peran / Hak Akses (Role)" type="select" required>
                <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin (Tata Usaha)</option>
                <option value="superadmin" {{ old('role') === 'superadmin' ? 'selected' : '' }}>Superadmin</option>
                <option value="guru" {{ old('role') === 'guru' ? 'selected' : '' }}>Guru</option>
                <option value="siswa" {{ old('role') === 'siswa' ? 'selected' : '' }}>Siswa</option>
            </x-form-field>

            <div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded border-line text-primary focus:ring-primary">
                    <span class="text-sm font-semibold text-ink">Akun Aktif (Dapat Login)</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('admin.users.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" :disabled="submitting" :aria-busy="submitting" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Simpan Akun</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
