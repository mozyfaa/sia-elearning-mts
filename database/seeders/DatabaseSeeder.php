<?php

namespace Database\Seeders;

use App\Enums\AnnouncementCategory;
use App\Enums\SppPaymentMethod;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\GalleryItem;
use App\Models\PpdbQuota;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SchoolProfile;
use App\Models\SppBill;
use App\Models\SppPayment;
use App\Models\SppTariff;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database idempotently.
     */
    public function run(): void
    {
        // 1. Akun Pengguna Utama
        $superadmin = User::updateOrCreate(
            ['email' => 'superadmin@mts.com'],
            [
                'name' => 'Super Administrator MTs',
                'password' => Hash::make(bin2hex(random_bytes(24))),
                'role' => UserRole::SUPERADMIN,
                'is_active' => true,
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => 'admin@mts.com'],
            [
                'name' => 'Administrator TU',
                'password' => Hash::make(bin2hex(random_bytes(24))),
                'role' => UserRole::ADMIN,
                'is_active' => true,
            ]
        );

        $guru = User::updateOrCreate(
            ['email' => 'guru@mts.com'],
            [
                'name' => 'Ustadz Ahmad Fauzi, S.Pd.',
                'password' => Hash::make(bin2hex(random_bytes(24))),
                'role' => UserRole::GURU,
                'is_active' => true,
            ]
        );

        $siswa = User::updateOrCreate(
            ['email' => 'siswa@mts.com'],
            [
                'name' => 'Muhammad Rizky Pratama',
                'password' => Hash::make(bin2hex(random_bytes(24))),
                'role' => UserRole::SISWA,
                'is_active' => true,
            ]
        );

        // 2. Profil Sekolah (School Profile)
        SchoolProfile::updateOrCreate(
            ['id' => 1],
            [
                'name' => 'MTs SA Raudhotut Tholibin Kembaran',
                'official_name' => 'MTsS SA Raudhotut Tholibin Kembaran',
                'npsn' => '20363426',
                'school_status' => 'Swasta',
                'founded_date' => '2010-10-20',
                'logo' => null,
                'address' => 'Jl. Pesantren RT 02 RW 07, Desa Dukuhwaluh, Kecamatan Kembaran, Kabupaten Banyumas, Jawa Tengah',
                'email' => 'info@mtssaraudhotuttholibin.sch.id',
                'phone' => '081228491234',
                'service_hours' => 'Senin - Sabtu: 07.00 - 14.30 WIB',
                'social_links' => [
                    'facebook' => 'https://facebook.com/mtssaraudhotuttholibin',
                    'instagram' => 'https://instagram.com/mtssaraudhotuttholibin',
                    'youtube' => 'https://youtube.com/@mtssaraudhotuttholibin',
                ],
                'short_description' => 'MTs SA Raudhotut Tholibin Kembaran adalah lembaga pendidikan tingkat Madrasah Tsanawiyah dengan sistem Satu Atap (SA) yang terletak di Kabupaten Banyumas, Jawa Tengah.',
                'welcome_message' => "Assalamu'alaikum Warahmatullahi Wabarakatuh. Selamat datang di portal resmi MTs SA Raudhotut Tholibin Kembaran. Kami berkomitmen menyelenggarakan pendidikan madrasah tsanawiyah berbasis pondok pesantren dengan sistem Satu Atap (SA) di Kabupaten Banyumas yang berlandaskan nilai-nilai islami, mengedepankan kualitas intelektual, spiritual, dan moral para santri agar siap menyongsong masa depan dengan keimanan dan kecakapan ilmu.",
                'headmaster_name' => 'K.H. Masruchin, S.Pd.I',
                'headmaster_photo' => null,
                'history' => 'MTs SA Raudhotut Tholibin Kembaran didirikan pada tanggal 20 Oktober 2010 oleh para tokoh agama, pengasuh pondok pesantren, dan pegiat pendidikan Islam di Desa Dukuhwaluh, Kecamatan Kembaran, Kabupaten Banyumas, Jawa Tengah. Dengan mengusung sistem Satu Atap (SA), madrasah ini memadukan kurikulum Kementerian Agama dengan pendidikan kepesantrenan, membimbing santri mendalami ilmu agama (tafaqquh fiddin) sekaligus unggul dalam ilmu pengetahuan umum dan teknologi.',
                'vision' => "Terwujudnya Santri yang Beraqidah Kokoh, Berakhlak Karimah, Unggul dalam Prestasi, dan Mandiri Berlandaskan Nilai-Nilai Pesantren.",
                'mission' => "1. Menanamkan aqidah ahlussunnah wal jama'ah dan pembiasaan ibadah praktis sehari-hari.\n2. Melaksanakan pembelajaran terpadu antara kurikulum madrasah dan kepesantrenan satu atap.\n3. Mengembangkan potensi bakat, minat, dan kecakapan hidup santri di bidang akademik maupun keagamaan.\n4. Membangun kultur madrasah yang bersih, asri, disiplin, dan berkarakter islami di lingkungan Banyumas.",
                'org_structure_image' => null,
                'accreditation' => 'B',
                'accreditation_sk' => '137/BAP-SM/X/2014',
                'treasurer_name' => 'Siti Aminah, S.E.',
                'ppdb_requirements' => "1. Calon santri/siswa berusia maksimal 15 tahun pada awal tahun ajaran baru.\n2. Menyerahkan scan Ijazah / SKL SD/MI asli atau surat keterangan lulus dari madrasah/sekolah asal.\n3. Menyerahkan scan Akta Kelahiran dan Kartu Keluarga (KK) yang masih berlaku.\n4. Pas foto formal calon siswa berlatar belakang merah/biru ukuran 3x4.\n5. Nilai rata-rata rapor kelas 4 - 6 semester ganjil minimal 75,00.\n6. Khusus Jalur Afirmasi wajib menyertakan bukti kepemilikan Kartu Indonesia Pintar (KIP) / PKH / SKTM resmi.",
                'ppdb_flow' => "1. Registrasi Akun: Mengisi formulir online melalui website madrasah untuk memperoleh akun pendaftaran.\n2. Unggah Dokumen: Masuk ke dashboard calon siswa dan mengunggah berkas persyaratan sesuai ketentuan.\n3. Verifikasi Panitia: Panitia PPDB memverifikasi keabsahan dokumen berkas pendaftaran.\n4. Pengumuman Kelulusan: Keputusan kelulusan dapat dipantau langsung pada akun siswa.\n5. Registrasi Otomatis: Siswa yang diterima langsung memperoleh Nomor Induk Siswa (NIS) dan penempatan kelas.",
            ]
        );

        // 3. Profil Guru
        Teacher::updateOrCreate(
            ['user_id' => $guru->id],
            [
                'nip' => '198205122008011005',
                'subject' => 'Matematika & IPA Terpadu',
                'phone' => '081234567890',
                'photo' => null,
                'position' => 'Wali Kelas VII A & Koordinator Kurikulum',
                'show_on_profile' => true,
            ]
        );

        // Tambah contoh guru lain untuk profil madrasah
        $guru2User = User::updateOrCreate(
            ['email' => 'nurhasanah@mts.com'],
            [
                'name' => 'Ustadzah Nurhasanah, M.Pd.',
                'password' => Hash::make(bin2hex(random_bytes(24))),
                'role' => UserRole::GURU,
                'is_active' => true,
            ]
        );

        Teacher::updateOrCreate(
            ['user_id' => $guru2User->id],
            [
                'nip' => '198503142010012012',
                'subject' => "Bahasa Arab & Al-Qur'an Hadits",
                'phone' => '081298765432',
                'photo' => null,
                'position' => "Koordinator Program Tahfidz",
                'show_on_profile' => true,
            ]
        );

        // 4. Tahun Ajaran Aktif (2026/2027)
        $academicYear = AcademicYear::updateOrCreate(
            ['name' => '2026/2027'],
            [
                'start_date' => '2026-07-01',
                'end_date' => '2027-06-30',
                'is_active' => true,
            ]
        );

        // 5. Rombel / Kelas (Classrooms)
        $class7A = Classroom::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'VII A'],
            [
                'grade_level' => 7,
                'homeroom_teacher_id' => $guru->id,
                'capacity' => 32,
            ]
        );

        Classroom::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'VII B'],
            [
                'grade_level' => 7,
                'homeroom_teacher_id' => $guru2User->id,
                'capacity' => 32,
            ]
        );

        Classroom::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'VIII A'],
            ['grade_level' => 8, 'homeroom_teacher_id' => null, 'capacity' => 32]
        );

        Classroom::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'VIII B'],
            ['grade_level' => 8, 'homeroom_teacher_id' => null, 'capacity' => 32]
        );

        Classroom::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'IX A'],
            ['grade_level' => 9, 'homeroom_teacher_id' => null, 'capacity' => 32]
        );

        Classroom::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'IX B'],
            ['grade_level' => 9, 'homeroom_teacher_id' => null, 'capacity' => 32]
        );

        // 6. Gelombang PPDB (PPDB Waves)
        $wave1 = PpdbWave::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'Gelombang 1'],
            [
                'start_date' => '2026-01-01',
                'end_date' => '2026-03-31',
                'is_active' => false,
            ]
        );

        $wave2 = PpdbWave::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'Gelombang 2'],
            [
                'start_date' => '2026-04-01',
                'end_date' => '2026-10-31',
                'is_active' => true,
            ]
        );

        $wave3 = PpdbWave::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => 'Gelombang 3'],
            [
                'start_date' => '2026-11-01',
                'end_date' => '2026-12-31',
                'is_active' => false,
            ]
        );

        // 7. Jalur PPDB (PPDB Tracks)
        $trackReg = PpdbTrack::updateOrCreate(
            ['code' => 'REG'],
            [
                'name' => 'Reguler',
                'requires_kip' => false,
            ]
        );

        $trackPrs = PpdbTrack::updateOrCreate(
            ['code' => 'PRS'],
            [
                'name' => 'Prestasi',
                'requires_kip' => false,
            ]
        );

        $trackAfr = PpdbTrack::updateOrCreate(
            ['code' => 'AFR'],
            [
                'name' => 'Afirmasi',
                'requires_kip' => true,
            ]
        );

        // 8. Kuota PPDB (PPDB Quotas)
        foreach ([$wave1, $wave2, $wave3] as $w) {
            PpdbQuota::updateOrCreate(
                ['ppdb_wave_id' => $w->id, 'ppdb_track_id' => $trackReg->id],
                ['quota' => 60]
            );
            PpdbQuota::updateOrCreate(
                ['ppdb_wave_id' => $w->id, 'ppdb_track_id' => $trackPrs->id],
                ['quota' => 25]
            );
            PpdbQuota::updateOrCreate(
                ['ppdb_wave_id' => $w->id, 'ppdb_track_id' => $trackAfr->id],
                ['quota' => 20]
            );
        }

        // 9. Tarif SPP (SPP Tariffs)
        $tariffsData = [
            $wave1->id => [$trackReg->id => 150000, $trackPrs->id => 120000, $trackAfr->id => 75000],
            $wave2->id => [$trackReg->id => 160000, $trackPrs->id => 130000, $trackAfr->id => 80000],
            $wave3->id => [$trackReg->id => 175000, $trackPrs->id => 140000, $trackAfr->id => 90000],
        ];

        foreach ($tariffsData as $wId => $tracks) {
            foreach ($tracks as $tId => $amount) {
                SppTariff::updateOrCreate(
                    [
                        'academic_year_id' => $academicYear->id,
                        'ppdb_wave_id' => $wId,
                        'ppdb_track_id' => $tId,
                    ],
                    [
                        'amount_per_month' => $amount,
                    ]
                );
            }
        }

        // 10. Data Siswa Aktif Contoh (siswa@mts.com)
        $student = Student::updateOrCreate(
            ['user_id' => $siswa->id],
            [
                'ppdb_registration_id' => null,
                'nis' => '20260001',
                'nisn' => '0098765432',
                'nik' => '0000000000000000',
                'full_name' => 'Muhammad Rizky Pratama',
                'gender' => 'L',
                'birth_place' => 'Jakarta',
                'birth_date' => '2012-05-14',
                'address' => 'Jl. Kebon Jeruk No. 12 RT 04/05, Jakarta Barat',
                'phone' => '085712345678',
                'father_name' => 'Hendra Pratama',
                'mother_name' => 'Dewi Sartika',
                'guardian_name' => null,
                'guardian_phone' => '085712345678',
                'classroom_id' => $class7A->id,
                'entry_academic_year_id' => $academicYear->id,
                'ppdb_wave_id' => $wave2->id,
                'ppdb_track_id' => $trackReg->id,
                'status' => 'active',
            ]
        );

        // 11. Generate 12 Bulan Tagihan SPP (Juli 2026 - Juni 2027) untuk Siswa Contoh
        $monthsSetup = [
            ['month' => 7, 'year' => 2026, 'due' => '2026-07-01'],
            ['month' => 8, 'year' => 2026, 'due' => '2026-08-01'],
            ['month' => 9, 'year' => 2026, 'due' => '2026-09-01'],
            ['month' => 10, 'year' => 2026, 'due' => '2026-10-01'],
            ['month' => 11, 'year' => 2026, 'due' => '2026-11-01'],
            ['month' => 12, 'year' => 2026, 'due' => '2026-12-01'],
            ['month' => 1, 'year' => 2027, 'due' => '2027-01-01'],
            ['month' => 2, 'year' => 2027, 'due' => '2027-02-01'],
            ['month' => 3, 'year' => 2027, 'due' => '2027-03-01'],
            ['month' => 4, 'year' => 2027, 'due' => '2027-04-01'],
            ['month' => 5, 'year' => 2027, 'due' => '2027-05-01'],
            ['month' => 6, 'year' => 2027, 'due' => '2027-06-01'],
        ];

        // Buat atau cari pembayaran contoh untuk bulan Juli & Agustus 2026
        $payment = SppPayment::updateOrCreate(
            ['receipt_number' => 'KW/2026/07/0001'],
            [
                'student_id' => $student->id,
                'total_amount' => 320000,
                'method' => SppPaymentMethod::TRANSFER,
                'paid_at' => '2026-07-10',
                'proof_path' => null,
                'note' => 'Pembayaran SPP Bulan Juli & Agustus 2026',
                'received_by' => $admin->id,
            ]
        );

        foreach ($monthsSetup as $m) {
            $isPaid = in_array($m['month'], [7, 8]) && $m['year'] === 2026;

            SppBill::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'month' => $m['month'],
                    'year' => $m['year'],
                ],
                [
                    'academic_year_id' => $academicYear->id,
                    'amount' => 160000,
                    'due_date' => $m['due'],
                    'status' => $isPaid ? 'paid' : 'unpaid',
                    'paid_at' => $isPaid ? '2026-07-10 10:15:00' : null,
                    'spp_payment_id' => $isPaid ? $payment->id : null,
                ]
            );
        }

        // 12. Berita & Pengumuman
        $announcements = [
            [
                'title' => 'Pembukaan Pendaftaran Peserta Didik Baru (PPDB) Tahun Ajaran 2026/2027',
                'slug' => 'pembukaan-ppdb-2026-2027',
                'excerpt' => 'MTs SA Raudhotut Tholibin Kembaran resmi membuka pendaftaran santri baru Gelombang 2 untuk seluruh jalur pendaftaran.',
                'content' => "<p>Alhamdulillah, MTs SA Raudhotut Tholibin Kembaran secara resmi mengumumkan pembukaan Pendaftaran Peserta Didik Baru (PPDB) Tahun Ajaran 2026/2027 di kampus Dukuhwaluh, Kembaran, Banyumas. Pendaftaran gelombang kedua ini dibuka untuk Jalur Reguler, Jalur Prestasi (Akademik & Tahfidz), serta Jalur Afirmasi (KIP/PKH).</p><p>Calon santri dan wali murid dapat melakukan pendaftaran langsung secara online melalui portal resmi ini tanpa perlu datang ke kampus madrasah pada tahap awal. Pastikan seluruh berkas kelengkapan disiapkan dengan format digital yang jelas.</p><p>Untuk informasi persyaratan dan kuota, silakan kunjungi menu Info PPDB pada website ini.</p>",
                'category' => AnnouncementCategory::PENGUMUMAN,
                'is_important' => true,
                'is_published' => true,
                'published_at' => Carbon::parse('2026-04-01 08:00:00'),
                'author_id' => $admin->id,
            ],
            [
                'title' => 'Santri MTs SA Raudhotut Tholibin Raih Juara 1 Kompetisi Sains Madrasah Tingkat Kabupaten',
                'slug' => 'juara-1-ksm-tingkat-kabupaten-2026',
                'excerpt' => 'Ananda Fatih Azzam berhasil menorehkan prestasi membanggakan dengan meraih medali emas pada cabang Matematika Terintegrasi tingkat Kabupaten Banyumas.',
                'content' => "<p>Keluarga besar MTs SA Raudhotut Tholibin Kembaran patut berbangga atas pencapaian luar biasa salah satu santri terbaik kami, Ananda Fatih Azzam (Kelas VIII A), yang berhasil meraih Juara 1 (Medali Emas) dalam ajang bergengsi Kompetisi Sains Madrasah (KSM) Tingkat Kabupaten Banyumas tahun 2026.</p><p>Kepala Madrasah menyampaikan apresiasi setinggi-tingginya kepada para pembimbing dan tim sains madrasah atas kerja keras dan dedikasinya. Semoga prestasi ini menjadi pemicu semangat belajar seluruh santri.</p>",
                'category' => AnnouncementCategory::BERITA,
                'is_important' => false,
                'is_published' => true,
                'published_at' => Carbon::parse('2026-05-18 10:30:00'),
                'author_id' => $admin->id,
            ],
            [
                'title' => 'Peringatan Isra Mi\'raj 1448 H dan Doa Bersama Santri di Pesantren Raudhotut Tholibin',
                'slug' => 'peringatan-isra-miraj-1448h',
                'excerpt' => 'Kegiatan tabligh akbar dan munajat bersama diisi tausiyah keagamaan diikuti seluruh santri dan asatidz di Dukuhwaluh Kembaran.',
                'content' => "<p>Dalam rangka memperingati Isra Mi'raj Nabi Muhammad SAW 1448 H sekaligus menyongsong persiapan Asesmen Madrasah, MTs SA Raudhotut Tholibin Kembaran menggelar acara peringatan yang dirangkai dengan doa dan munajat bersama di kompleks pondok pesantren.</p><p>Acara ini berlangsung khidmat dengan pembacaan sholawat, khatmil Qur'an, dan tausiyah refleksi nilai-nilai shalat dalam membentuk karakter santri yang berintegritas tinggi.</p>",
                'category' => AnnouncementCategory::BERITA,
                'is_important' => false,
                'is_published' => true,
                'published_at' => Carbon::parse('2026-08-20 14:00:00'),
                'author_id' => $admin->id,
            ],
        ];

        foreach ($announcements as $item) {
            Announcement::updateOrCreate(
                ['slug' => $item['slug']],
                $item
            );
        }

        // 13. Galeri Foto Kegiatan (Gallery Items)
        $gallery = [
            ['title' => 'Upacara Bendera Hari Santri Nasional', 'image' => 'gallery/sample-1.jpg', 'sort_order' => 1],
            ['title' => 'Laboratorium Komputer dan Multimedia', 'image' => 'gallery/sample-2.jpg', 'sort_order' => 2],
            ['title' => 'Kegiatan Tahfidz Al-Qur\'an Pagi Hari', 'image' => 'gallery/sample-3.jpg', 'sort_order' => 3],
            ['title' => 'Ekstrakurikuler Robotika dan Coding', 'image' => 'gallery/sample-4.jpg', 'sort_order' => 4],
        ];

        foreach ($gallery as $g) {
            GalleryItem::updateOrCreate(
                ['title' => $g['title']],
                $g
            );
        }
    }
}