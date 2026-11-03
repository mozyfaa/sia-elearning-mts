<x-layouts.public title="Formulir Pendaftaran PPDB Online">
    <!-- Header Banner -->
    <section class="bg-primary text-white py-10 md:py-14">
        <div class="mx-auto w-full max-w-4xl px-4 sm:px-6 lg:px-8 text-center">
            <span class="inline-block rounded-full bg-accent/20 border border-accent/40 px-3.5 py-1 text-xs font-bold text-accent mb-3">
                {{ $activeWave->name }} &bull; T.A. {{ $activeWave->academicYear->name }}
            </span>
            <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-white">
                Formulir Pendaftaran Santri Baru
            </h1>
            <p class="mt-2 text-sm text-white/80 max-w-xl mx-auto">
                Silakan lengkapi formulir pendaftaran di bawah ini secara cermat. Data akun otomatis dibuat untuk memantau status seleksi.
            </p>
        </div>
    </section>

    <div class="mx-auto w-full max-w-4xl px-4 sm:px-6 lg:px-8 py-10 md:py-14">
        <!-- Error Summary Box (jika ada error validasi) -->
        @if ($errors->any())
            <div class="card bg-danger-soft border-danger/30 p-4 mb-8" role="alert">
                <div class="flex items-start gap-3">
                    <x-icon name="exclamation-triangle" class="size-5 text-danger shrink-0 mt-0.5" />
                    <div>
                        <h4 class="text-sm font-bold text-danger">Terdapat kesalahan dalam pengisian formulir:</h4>
                        <ul class="mt-1 list-disc list-inside text-xs text-danger/90 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('ppdb.register.store') }}" class="space-y-8" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf

            <!-- 1. PILIHAN JALUR -->
            <div class="card p-6 md:p-8 space-y-4">
                <div class="flex items-center gap-3 border-b border-line pb-3">
                    <div class="size-8 rounded-full bg-primary text-white font-bold flex items-center justify-center text-sm">
                        1
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-ink">Pilihan Jalur Pendaftaran</h2>
                        <span class="text-xs text-muted">Pilih jalur yang sesuai dengan kualifikasi calon santri</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                    @foreach($tracks as $track)
                        <label class="relative flex flex-col p-4 rounded-xl border-2 cursor-pointer transition hover:bg-secondary/40 {{ old('ppdb_track_id') == $track->id ? 'border-primary bg-secondary' : 'border-line bg-white' }}">
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-bold text-sm text-ink">{{ $track->name }}</span>
                                <input
                                    type="radio"
                                    name="ppdb_track_id"
                                    value="{{ $track->id }}"
                                    {{ old('ppdb_track_id', $loop->first ? $track->id : '') == $track->id ? 'checked' : '' }}
                                    class="size-4 text-primary focus:ring-primary"
                                    required
                                >
                            </div>
                            <span class="text-xs text-muted">
                                @if($track->code === 'REG')
                                    Seleksi berkas & nilai rapor umum
                                @elseif($track->code === 'PRS')
                                    Prestasi akademik / tahfidz Al-Qur'an
                                @elseif($track->code === 'AFR')
                                    Keluarga pra-sejahtera (Wajib KIP)
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('ppdb_track_id')
                    <p class="error-text text-xs">{{ $message }}</p>
                @enderror
            </div>

            <!-- 2. DATA CALON SANTRI -->
            <div class="card p-6 md:p-8 space-y-4">
                <div class="flex items-center gap-3 border-b border-line pb-3">
                    <div class="size-8 rounded-full bg-primary text-white font-bold flex items-center justify-center text-sm">
                        2
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-ink">Data Calon Santri</h2>
                        <span class="text-xs text-muted">Data pribadi calon siswa sesuai Akta Kelahiran dan Kartu Keluarga</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <x-form-field name="full_name" label="Nama Lengkap Calon Santri" required placeholder="Sesuai dokumen resmi" />
                    </div>

                    <x-form-field name="nisn" label="NISN (10 Digit Angka)" required placeholder="Contoh: 0098765432" help="Nomor Induk Siswa Nasional dari SD/MI" />

                    <x-form-field name="gender" label="Jenis Kelamin" type="select" required>
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        <option value="L" {{ old('gender') === 'L' ? 'selected' : '' }}>Laki-laki (Ikhwan)</option>
                        <option value="P" {{ old('gender') === 'P' ? 'selected' : '' }}>Perempuan (Akhwat)</option>
                    </x-form-field>

                    <x-form-field name="nik" label="NIK Calon Siswa (16 Digit)" required placeholder="Nomor Induk Kependudukan di KK" />

                    <x-form-field name="family_card_number" label="Nomor Kartu Keluarga (16 Digit)" required placeholder="Nomor KK di bagian atas kartu" />

                    <x-form-field name="birth_place" label="Tempat Lahir" required placeholder="Kota kelahiran" />

                    <x-form-field name="birth_date" label="Tanggal Lahir" type="date" required />

                    <x-form-field name="phone" label="Nomor Telepon / WhatsApp Siswa/Wali" required placeholder="Contoh: 08123456789" />

                    <div class="sm:col-span-2">
                        <x-form-field name="address" label="Alamat Tempat Tinggal Lengkap" type="textarea" required rows="2" placeholder="Nama jalan, RT/RW, kelurahan, kecamatan, kota..." />
                    </div>
                </div>
            </div>

            <!-- 3. ASAL SEKOLAH -->
            <div class="card p-6 md:p-8 space-y-4">
                <div class="flex items-center gap-3 border-b border-line pb-3">
                    <div class="size-8 rounded-full bg-primary text-white font-bold flex items-center justify-center text-sm">
                        3
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-ink">Asal Sekolah / Madrasah</h2>
                        <span class="text-xs text-muted">Informasi sekolah jenjang sebelumnya (SD / MI sederajat)</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <x-form-field name="previous_school" label="Nama Sekolah Asal (SD / MI)" required placeholder="Contoh: MI Al-Ikhlas Jakarta" />
                    </div>

                    <x-form-field name="graduation_year" label="Tahun Lulus" required :value="old('graduation_year', '2026')" placeholder="2026" />

                    <div class="sm:col-span-3">
                        <x-form-field name="report_average" label="Nilai Rata-Rata Rapor (Semester 1-5)" placeholder="Contoh: 85.50" help="Nilai rata-rata rapor dari kelas 4 sampai 6 semester ganjil." />
                    </div>
                </div>
            </div>

            <!-- 4. DATA ORANG TUA / WALI -->
            <div class="card p-6 md:p-8 space-y-4">
                <div class="flex items-center gap-3 border-b border-line pb-3">
                    <div class="size-8 rounded-full bg-primary text-white font-bold flex items-center justify-center text-sm">
                        4
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-ink">Data Orang Tua & Wali</h2>
                        <span class="text-xs text-muted">Informasi identitas ayah, ibu, atau wali murid</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form-field name="father_name" label="Nama Lengkap Ayah" required placeholder="Nama ayah kandung" />
                    <x-form-field name="father_job" label="Pekerjaan Ayah" required placeholder="Contoh: Wiraswasta / Karyawan Swasta / PNS" />

                    <x-form-field name="mother_name" label="Nama Lengkap Ibu" required placeholder="Nama ibu kandung" />
                    <x-form-field name="mother_job" label="Pekerjaan Ibu" required placeholder="Contoh: Ibu Rumah Tangga / Guru" />

                    <x-form-field name="guardian_name" label="Nama Wali (Jika Tinggal Bersama Wali)" placeholder="Kosongkan jika tinggal bersama orang tua" />
                    <x-form-field name="guardian_phone" label="Nomor Telepon Orang Tua / Wali Aktif" required placeholder="Contoh: 085712345678" />
                </div>
            </div>

            <!-- 5. PEMBUATAN AKUN -->
            <div class="card p-6 md:p-8 space-y-4 bg-secondary/30 border-primary/20">
                <div class="flex items-center gap-3 border-b border-line pb-3">
                    <div class="size-8 rounded-full bg-accent text-white font-bold flex items-center justify-center text-sm">
                        5
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-ink">Akun Pendaftaran Siswa</h2>
                        <span class="text-xs text-muted">Akun ini digunakan untuk login, mengunggah berkas, dan memantau kelulusan</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <x-form-field name="email" label="Alamat Email Aktif (Sebagai Username Login)" type="email" required placeholder="email.anda@gmail.com" />
                    </div>

                    <x-form-field name="password" label="Kata Sandi Akun" type="password" required help="Minimal 8 karakter." />
                    <x-form-field name="password_confirmation" label="Ulangi Kata Sandi" type="password" required />
                </div>
            </div>

            <!-- PERNYATAAN & SUBMIT BUTTON -->
            <div class="pt-4">
                <p class="text-xs text-muted text-center mb-4">
                    Dengan menekan tombol di bawah, saya menyatakan bahwa data yang diisikan adalah benar dan dapat dipertanggungjawabkan sesuai berkas resmi.
                </p>

                <button
                    type="submit"
                    :disabled="submitting"
                    class="btn-accent btn-lg w-full text-center py-3.5 shadow-lg flex items-center justify-center gap-2"
                >
                    <span x-show="!submitting">Kirim Pendaftaran & Masuk ke Dashboard</span>
                    <span x-show="submitting" style="display: none;">Memproses Pendaftaran...</span>
                    <x-icon name="arrow-right" class="size-5" />
                </button>
            </div>
        </form>
    </div>
</x-layouts.public>
