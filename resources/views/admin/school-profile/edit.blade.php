<x-layouts.dashboard title="Pengaturan Profil Sekolah">
    <x-page-header
        title="Pengaturan Profil Madrasah"
        :breadcrumbs="['Konten' => null, 'Profil Sekolah' => null]"
    />

    <form method="POST" action="{{ route('admin.school-profile.update') }}" enctype="multipart/form-data" class="space-y-8">
        @csrf
        @method('PUT')

        <!-- 1. Identitas Utama & Logo -->
        <div class="card space-y-6">
            <h3 class="text-base font-bold text-ink border-b border-line pb-3">Identitas Utama & Logo</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <x-form-field name="name" label="Nama Madrasah (Tampilan Utama/Navbar)" :value="$school->name" required />
                <x-form-field name="official_name" label="Nama Resmi Madrasah" :value="$school->official_name" placeholder="Contoh: MTsS SA Raudhotut Tholibin Kembaran" />
                <x-form-field name="npsn" label="NPSN (Nomor Pokok Sekolah Nasional)" :value="$school->npsn" placeholder="Contoh: 20363426" />
                <x-form-field name="school_status" label="Status Sekolah" :value="$school->school_status ?? 'Swasta'" required placeholder="Contoh: Swasta" />
                <x-form-field name="founded_date" label="Tanggal Pendirian" type="date" :value="$school->founded_date ? $school->founded_date->format('Y-m-d') : ''" />
                <x-form-field name="accreditation" label="Peringkat Akreditasi" :value="$school->accreditation" required placeholder="Contoh: B" />
                <x-form-field name="accreditation_sk" label="Nomor SK Akreditasi" :value="$school->accreditation_sk" placeholder="Contoh: 137/BAP-SM/X/2014" />
                <x-form-field name="email" label="Email Resmi" type="email" :value="$school->email" required />
                <x-form-field name="phone" label="Nomor Telepon" :value="$school->phone" required />
                <x-form-field name="service_hours" label="Jam Layanan Tata Usaha" :value="$school->service_hours" required />
                <x-form-field name="treasurer_name" label="Nama Bendahara (Tanda Tangan Kwitansi)" :value="$school->treasurer_name" required />
            </div>

            <x-form-field name="short_description" label="Deskripsi Singkat Madrasah" type="textarea" :value="$school->short_description" rows="2" />
            <x-form-field name="address" label="Alamat Lengkap Madrasah" type="textarea" :value="$school->address" required rows="2" />

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-2">
                <!-- Logo -->
                <div class="space-y-2">
                    <label class="label">Logo Madrasah</label>
                    @if($school->logo)
                        <img src="{{ asset('storage/' . $school->logo) }}" alt="Logo" class="size-16 object-contain mb-2 rounded-lg border border-line p-1 bg-surface">
                    @endif
                    <input type="file" name="logo" accept="image/*" class="input text-xs py-1.5">
                    <p class="help">Format: JPG, PNG, WebP (Maks. 2 MB)</p>
                </div>

                <!-- Foto Kepala Madrasah -->
                <div class="space-y-2">
                    <label class="label">Foto Kepala Madrasah</label>
                    @if($school->headmaster_photo)
                        <img src="{{ asset('storage/' . $school->headmaster_photo) }}" alt="Foto Kepala" class="w-16 h-20 object-cover mb-2 rounded-lg border border-line">
                    @endif
                    <input type="file" name="headmaster_photo" accept="image/*" class="input text-xs py-1.5">
                    <p class="help">Format: JPG, PNG, WebP (Maks. 2 MB)</p>
                </div>

                <!-- Gambar Struktur -->
                <div class="space-y-2">
                    <label class="label">Bagan Struktur Organisasi</label>
                    @if($school->org_structure_image)
                        <img src="{{ asset('storage/' . $school->org_structure_image) }}" alt="Struktur" class="w-24 h-16 object-cover mb-2 rounded-lg border border-line">
                    @endif
                    <input type="file" name="org_structure_image" accept="image/*" class="input text-xs py-1.5">
                    <p class="help">Format: JPG, PNG, WebP (Maks. 2 MB)</p>
                </div>
            </div>
        </div>

        <!-- 2. Kepala Madrasah & Sambutan -->
        <div class="card space-y-6">
            <h3 class="text-base font-bold text-ink border-b border-line pb-3">Kepala Madrasah & Sambutan</h3>
            <x-form-field name="headmaster_name" label="Nama Lengkap Kepala Madrasah" :value="$school->headmaster_name" required />
            <x-form-field name="welcome_message" label="Teks Sambutan Beranda" type="textarea" :value="$school->welcome_message" required rows="4" />
        </div>

        <!-- 3. Visi, Misi & Sejarah -->
        <div class="card space-y-6">
            <h3 class="text-base font-bold text-ink border-b border-line pb-3">Visi, Misi & Sejarah</h3>
            <x-form-field name="vision" label="Visi Madrasah" type="textarea" :value="$school->vision" required rows="2" />
            <x-form-field name="mission" label="Misi Madrasah" type="textarea" :value="$school->mission" required rows="4" help="Gunakan nomor baris baru untuk tiap butir misi." />
            <x-form-field name="history" label="Sejarah Singkat Madrasah" type="textarea" :value="$school->history" required rows="4" />
        </div>

        <!-- 4. Syarat & Alur PPDB -->
        <div class="card space-y-6">
            <h3 class="text-base font-bold text-ink border-b border-line pb-3">Ketentuan & Panduan PPDB</h3>
            <x-form-field name="ppdb_requirements" label="Persyaratan Berkas PPDB" type="textarea" :value="$school->ppdb_requirements" required rows="5" />
            <x-form-field name="ppdb_flow" label="Petunjuk Alur PPDB" type="textarea" :value="$school->ppdb_flow" required rows="5" />
        </div>

        <!-- 5. Tautan Media Sosial -->
        <div class="card space-y-6">
            <h3 class="text-base font-bold text-ink border-b border-line pb-3">Media Sosial</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <x-form-field name="social_links[facebook]" label="URL Facebook" :value="$school->social_links['facebook'] ?? ''" placeholder="https://facebook.com/..." />
                <x-form-field name="social_links[instagram]" label="URL Instagram" :value="$school->social_links['instagram'] ?? ''" placeholder="https://instagram.com/..." />
                <x-form-field name="social_links[youtube]" label="URL YouTube" :value="$school->social_links['youtube'] ?? ''" placeholder="https://youtube.com/@..." />
            </div>
        </div>

        <!-- Submit Button -->
        <div class="flex items-center justify-end gap-3">
            <button type="submit" class="btn-primary btn-lg">
                <x-icon name="check" class="size-5" />
                <span>Simpan Perubahan Profil</span>
            </button>
        </div>
    </form>
</x-layouts.dashboard>
