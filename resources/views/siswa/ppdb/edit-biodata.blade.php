<x-layouts.dashboard title="Ubah Biodata Calon Santri">
    <x-page-header
        title="Ubah Biodata Pendaftaran"
        :breadcrumbs="['PPDB' => route('siswa.ppdb.index'), 'Ubah Biodata' => null]"
    />

    <div class="card max-w-3xl">
        <form method="POST" action="{{ route('siswa.ppdb.update-biodata') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <h3 class="text-base font-bold text-ink border-b border-line pb-2">1. Data Calon Santri</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <x-form-field name="full_name" label="Nama Lengkap" :value="$registration->full_name" required />
                </div>
                <x-form-field name="gender" label="Jenis Kelamin" type="select" required>
                    <option value="L" {{ old('gender', $registration->gender) === 'L' ? 'selected' : '' }}>Laki-laki (Ikhwan)</option>
                    <option value="P" {{ old('gender', $registration->gender) === 'P' ? 'selected' : '' }}>Perempuan (Akhwat)</option>
                </x-form-field>
                <x-form-field name="phone" label="Nomor Telepon / WhatsApp" :value="$registration->phone" required />
                <x-form-field name="nik" label="NIK (16 Digit)" :value="$registration->nik" required />
                <x-form-field name="family_card_number" label="Nomor Kartu Keluarga" :value="$registration->family_card_number" required />
                <x-form-field name="birth_place" label="Tempat Lahir" :value="$registration->birth_place" required />
                <x-form-field name="birth_date" label="Tanggal Lahir" type="date" :value="$registration->birth_date->format('Y-m-d')" required />
                <div class="sm:col-span-2">
                    <x-form-field name="address" label="Alamat Lengkap" type="textarea" :value="$registration->address" required rows="2" />
                </div>
            </div>

            <h3 class="text-base font-bold text-ink border-b border-line pb-2 pt-4">2. Asal Sekolah</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <x-form-field name="previous_school" label="Nama Sekolah Asal (SD/MI)" :value="$registration->previous_school" required />
                </div>
                <x-form-field name="graduation_year" label="Tahun Lulus" :value="$registration->graduation_year" required />
                <div class="sm:col-span-3">
                    <x-form-field name="report_average" label="Nilai Rata-rata Rapor" :value="$registration->report_average" />
                </div>
            </div>

            <h3 class="text-base font-bold text-ink border-b border-line pb-2 pt-4">3. Data Orang Tua / Wali</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-field name="father_name" label="Nama Ayah" :value="$registration->father_name" required />
                <x-form-field name="father_job" label="Pekerjaan Ayah" :value="$registration->father_job" required />
                <x-form-field name="mother_name" label="Nama Ibu" :value="$registration->mother_name" required />
                <x-form-field name="mother_job" label="Pekerjaan Ibu" :value="$registration->mother_job" required />
                <x-form-field name="guardian_name" label="Nama Wali (Opsional)" :value="$registration->guardian_name" />
                <x-form-field name="guardian_phone" label="Nomor Telepon Orang Tua / Wali" :value="$registration->guardian_phone" required />
            </div>

            <div class="flex items-center justify-end gap-3 pt-6 border-t border-line">
                <a href="{{ route('siswa.ppdb.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Perbarui Biodata</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
