<x-layouts.dashboard title="Tambah Data Guru">
    <x-page-header
        title="Tambah Guru Baru"
        :breadcrumbs="['Pengguna' => null, 'Data Guru' => route('admin.teachers.index'), 'Tambah' => null]"
    />

    <div class="card max-w-2xl">
        <form method="POST" action="{{ route('admin.teachers.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="name" label="Nama Lengkap & Gelar" required placeholder="Contoh: Ustadz Ahmad Fauzi, S.Pd." />
                <x-form-field name="email" label="Alamat Email (Login)" type="email" required placeholder="guru@mts.com" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="password" label="Kata Sandi Akun" type="password" required />
                <x-form-field name="nip" label="NIP / NUPTK (Opsional)" placeholder="198205..." />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="subject" label="Mata Pelajaran yang Diampu" required placeholder="Contoh: Matematika & IPA" />
                <x-form-field name="phone" label="Nomor Telepon / WhatsApp" placeholder="08123456789" />
            </div>

            <x-form-field name="position" label="Tugas Tambahan / Jabatan" placeholder="Contoh: Koordinator Tahfidz / Waka Kesiswaan" />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="label">Foto Formal Guru</label>
                    <input type="file" name="photo" accept="image/*" class="input text-xs py-1.5">
                    <p class="help">Format: JPG, PNG, WebP (Maks. 2 MB)</p>
                </div>

                <div class="pt-6">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="show_on_profile" value="1" {{ old('show_on_profile', true) ? 'checked' : '' }} class="rounded border-line text-primary focus:ring-primary">
                        <span class="text-sm font-semibold text-ink">Tampilkan di Halaman Profil Publik</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('admin.teachers.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Simpan Guru Baru</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
