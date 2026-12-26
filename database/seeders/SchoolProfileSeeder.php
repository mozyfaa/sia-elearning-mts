<?php

namespace Database\Seeders;

use App\Models\SchoolProfile;
use Illuminate\Database\Seeder;

class SchoolProfileSeeder extends Seeder
{
    public function run(): void
    {
        SchoolProfile::firstOrCreate(['id' => 1], [
            'name' => 'MTs SA Raudhotut Tholibin Kembaran',
            'official_name' => 'MTsS SA Raudhotut Tholibin Kembaran',
            'npsn' => '20363426',
            'school_status' => 'Swasta',
            'founded_date' => '2010-10-20',
            'accreditation' => 'B',
            'accreditation_sk' => '137/BAP-SM/X/2014',
            'address' => 'Jl. Pesantren, Dusun II, Dukuhwaluh, Kec. Kembaran, Kabupaten Banyumas, Jawa Tengah 53182',
            'email' => 'info@mts.example',
            'phone' => '0895-3011-9983',
            'service_hours' => 'Senin–Minggu, 07.00–15.00 WIB',
            'welcome_message' => "Selamat datang di Portal Resmi MTsS SA Raudhotut Tholibin Kembaran, Dukuhwaluh, Kabupaten Banyumas. Portal Sistem Informasi Akademik (SIA) dan PPDB Online ini hadir untuk memudahkan orang tua, calon peserta didik, dan masyarakat dalam mengakses informasi profil madrasah, pengumuman kegiatan, pendaftaran peserta didik baru, serta layanan administrasi akademik secara transparan dan tertib.\n\nKami berkomitmen menyelenggarakan pendidikan tsanawiyah yang memadukan penguatan akhlakul karimah, dasar keislaman, dan capaian akademik guna membentuk generasi yang berilmu, mandiri, dan bermanfaat bagi masyarakat.",
            'headmaster_name' => 'Kepala Madrasah',
            'history' => "MTsS SA Raudhotut Tholibin Kembaran (NPSN 20363426) adalah madrasah tsanawiyah swasta di bawah naungan Yayasan Raudhotut Tholibin yang berlokasi di Jl. Pesantren, Dusun II, Dukuhwaluh, Kecamatan Kembaran, Kabupaten Banyumas, Jawa Tengah. Madrasah ini resmi berdiri pada 20 Oktober 2010 dengan semangat menghadirkan pendidikan menengah pertama berbasis keislaman dan karakter pesantren bagi masyarakat sekitar.\n\nDalam perjalanan pengembangannya, madrasah terus meningkatkan mutu pembelajaran, tata kelola administrasi akademik, dan pelayanan peserta didik hingga meraih status Akreditasi B berdasarkan SK 137/BAP-SM/X/2014. Kini layanan informasi publik, pendaftaran peserta didik baru (PPDB), dan administrasi akademik didukung melalui portal digital SIA MTs.",
            'vision' => 'Terwujudnya peserta didik MTsS SA Raudhotut Tholibin Kembaran yang beriman, berakhlakul karimah, berprestasi dalam ilmu pengetahuan, dan terampil berkarya berlandaskan nilai-nilai keislaman.',
            'mission' => "1. Menanamkan keimanan, ketakwaan, dan pembiasaan ibadah serta akhlakul karimah dalam keseharian peserta didik.\n2. Menyelenggarakan pembelajaran kurikulum madrasah secara aktif, terstruktur, dan berorientasi pada peningkatan kompetensi akademik.\n3. Mengembangkan potensi, kedisiplinan, dan kemandirian peserta didik melalui kegiatan pembinaan dan ekstrakurikuler.\n4. Menjalin sinergi yang harmonis antara madrasah, orang tua/wali, dan masyarakat dalam mendukung tumbuh kembang peserta didik.",
            'treasurer_name' => 'Bendahara Madrasah',
            'ppdb_requirements' => "1. Lulusan SD/MI atau sederajat.\n2. Mengisi formulir pendaftaran daring secara lengkap dan benar (data calon siswa, asal sekolah, serta data orang tua/wali).\n3. Menyiapkan dan mengunggah pindaian/foto dokumen wajib: Kartu Keluarga (KK), Akta Kelahiran, Ijazah/SKL, Pas Foto 3×4, dan Buku Rapor.\n4. Khusus jalur Afirmasi, melampirkan dokumen pendukung KIP/PKH/KKS sesuai ketentuan.\n5. Mengikuti tahapan verifikasi berkas dan ketentuan seleksi yang ditetapkan panitia PPDB madrasah.",
            'ppdb_flow' => "1. Pendaftaran Akun & Isi Data: Calon siswa atau orang tua mengisi formulir PPDB daring untuk memilih gelombang dan jalur serta melengkapi biodata.\n2. Unggah Berkas Persyaratan: Masuk ke dasbor pendaftar untuk mengunggah seluruh dokumen wajib secara jelas dan terbaca, lalu kirim untuk diverifikasi.\n3. Verifikasi & Seleksi Panitia: Panitia memeriksa kelengkapan serta keabsahan berkas; bila ada catatan revisi, pendaftar dapat segera memperbaikinya di dasbor.\n4. Pengumuman Hasil & Daftar Ulang: Status penerimaan tampil pada dasbor pendaftar beserta bukti pendaftaran resmi untuk tahap penempatan kelas dan aktivasi siswa.",
        ]);
    }
}
