<x-layouts.dashboard title="Ubah Data Guru">
    <x-page-header
        title="Ubah Data Guru"
        :breadcrumbs="['Pengguna' => null, 'Data Guru' => route('admin.teachers.index'), 'Ubah' => null]"
    />

    <div class="card max-w-2xl">
        <form method="POST" action="{{ route('admin.teachers.update', $teacher) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="name" label="Nama Lengkap & Gelar" :value="$teacher->user->name" required />
                <x-form-field name="email" label="Alamat Email (Login)" type="email" :value="$teacher->user->email" required />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="password" label="Ganti Kata Sandi (Opsional)" type="password" help="Biarkan kosong jika tidak diubah." />
                <x-form-field name="nip" label="NIP / NUPTK" :value="$teacher->nip" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="subject" label="Mata Pelajaran yang Diampu" :value="$teacher->subject" required />
                <x-form-field name="phone" label="Nomor Telepon" :value="$teacher->phone" />
            </div>

            <x-form-field name="position" label="Tugas Tambahan / Jabatan" :value="$teacher->position" />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="label">Foto Formal Guru</label>
                    @if($teacher->photo)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . $teacher->photo) }}" alt="" class="size-16 rounded-full object-cover border border-line">
                        </div>
                    @endif
                    <input type="file" name="photo" accept="image/*" class="input text-xs py-1.5">
                    <p class="help">Format: JPG, PNG, WebP (Maks. 2 MB)</p>
                </div>

                <div class="pt-6">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="show_on_profile" value="1" {{ old('show_on_profile', $teacher->show_on_profile) ? 'checked' : '' }} class="rounded border-line text-primary focus:ring-primary">
                        <span class="text-sm font-semibold text-ink">Tampilkan di Halaman Profil Publik</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('admin.teachers.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Perbarui Data</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
