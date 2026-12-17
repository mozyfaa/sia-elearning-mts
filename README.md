# Sistem Informasi Akademik MTs

Portal PPDB, Tes Seleksi, Manajemen Siswa, dan Pembayaran SPP Berbasis Laravel.

---

## 1. Deskripsi dan Tujuan Sistem

Sistem Informasi Akademik (SIA) MTs ini dibangun untuk mendukung digitalisasi layanan publik dan administrasi akademik pada **MTsS SA Raudhotut Tholibin Kembaran** (Kabupaten Banyumas, Jawa Tengah).

Tujuan utama sistem adalah menyediakan satu aplikasi web terintegrasi berbasis peran (*role-based*) untuk:
- Menyajikan informasi resmi madrasah, berita/pengumuman, galeri, serta jadwal dan kuota Penerimaan Peserta Didik Baru (PPDB) kepada masyarakat secara dinamis dari basis data.
- Mengelola alur PPDB daring dari pendaftaran calon siswa, unggah berkas ke penyimpanan privat, verifikasi berkas oleh panitia/Admin TU, pelaksanaan tes seleksi pilihan ganda, hingga konversi pendaftar diterima menjadi siswa aktif beserta penomoran NIS dan tagihan SPP awal dalam satu transaksi basis data.
- Mendukung pencatatan pembayaran SPP bulanan secara manual di loket madrasah, pembatalan transaksi (*void*) oleh Superadmin, penerbitan bukti pendaftaran dan kwitansi PDF, ekspor laporan Excel, serta pemantauan oleh wali kelas dan siswa/wali.

Cakupan aplikasi saat ini berfokus pada portal publik, PPDB, tes seleksi PPDB, manajemen siswa, dan SPP bulanan manual. Fitur E-Learning/LMS, *payment gateway* daring, notifikasi email SMTP operasional/WhatsApp, kenaikan kelas massal, dan kelulusan massal berada di luar cakupan implementasi.

---

## 2. Permasalahan yang Diselesaikan

Aplikasi ini dirancang untuk mengatasi beberapa kendala operasional administrasi madrasah yang sebelumnya berjalan terpisah atau manual:
- **Pendaftaran dan verifikasi PPDB terfragmentasi**: Pendaftar harus menyerahkan dokumen fisik tanpa pelacakan status revisi daring, sementara panitia rentan mengalami inkonsistensi pemeriksaan kuota dan kapasitas kelas.
- **Pelaksanaan tes seleksi PPDB**: Pengelolaan paket soal, revisi versi soal yang sudah dipakai, timer pengerjaan, dan keterkaitan status tes dengan keputusan penerimaan membutuhkan integritas data dan isolasi otorisasi.
- **Risiko kesalahan penomoran dan transaksi ganda**: Pembuatan Nomor Pendaftaran, Nomor Induk Siswa (NIS), nomor kwitansi SPP, serta pencatatan pembayaran multi-bulan memerlukan penguncian transaksi agar tidak terjadi duplikasi atau pembayaran ganda pada bulan yang sama.
- **Keterbatasan audit pembatalan dan pelaporan**: Pembatalan pembayaran membutuhkan alasan wajib dan pemulihan status tagihan yang konsisten tanpa menghapus arsip transaksi, disertai ekspor rekap pembayaran, tunggakan, dan pendaftar PPDB yang akurat.

---

## 3. Fitur Utama Aplikasi

### Portal Publik
- **Beranda** (`/`): Hero CTA PPDB, ringkasan statistik langsung dari database (siswa aktif, guru, rombongan belajar, pendaftar PPDB tahun berjalan, akreditasi), sambutan kepala madrasah, alur PPDB, berita terbaru, galeri kegiatan, dan informasi kontak.
- **Profil Madrasah** (`/profil`): Sejarah, visi dan misi, gambar struktur organisasi, serta daftar guru dengan penanda `show_on_profile`.
- **Berita & Pengumuman** (`/berita`, `/berita/{slug}`): Filter kategori (`berita` / `pengumuman`), penanda pengumuman penting, paginasi, dan halaman detail.
- **Info & Pendaftaran PPDB** (`/ppdb`, `/ppdb/daftar`): Syarat, alur, jadwal gelombang aktif, sisa kuota per jalur, dan formulir pendaftaran daring tanpa login (dengan *rate limiting* `throttle:10,1`).
- **Penanggalan Masehi + Hijriah**: Helper `HijriHelper` memakai `IntlDateFormatter` (`id_ID@calendar=islamic-civil`) dengan fallback perhitungan manual jika ekstensi `intl` tidak tersedia.

### PPDB Online, Verifikasi, dan Konversi Siswa
- **Pendaftaran atomik**: Pembuatan akun `siswa` dan record `ppdb_registrations` dalam satu transaksi basis data disertai nomor pendaftaran otomatis (`PPDB-{YYYY}-{seq4}`) dan *auto-login* ke dashboard pendaftar.
- **Berkas privat**: Unggah 5 berkas wajib (`birth_certificate`, `family_card`, `diploma`, `photo`, `report_card`) serta `kip` (wajib pada jalur dengan `requires_kip = true`) pada disk privat (`storage/app/private`).
- **Verifikasi & revisi**: Admin/Superadmin memeriksa pratinjau berkas privat, menyetujui atau menolak per berkas beserta catatan, meminta perbaikan (`revision`), atau memutuskan penolakan/penerimaan.
- **Konversi otomatis** (`ConvertRegistrationToStudent`): Satu transaksi basis data dengan row lock yang memvalidasi status berkas, aturan kewajiban tes seleksi, kuota gelombang–jalur, kapasitas kelas, dan ketersediaan tarif SPP, lalu membuat record `students`, NIS (`NisGenerator`), dan 12 tagihan SPP awal (Juli–Juni).

### Tes Seleksi PPDB (R1–R4)
- **Manajemen paket, versi, dan soal**: Pembuatan paket idempoten (`ppdb_exam_package_requests`), penomoran versi (`draft`, `published`, `archived`), durasi menit, butir soal pilihan ganda 4 opsi (`A`–`D`) dengan satu kunci jawaban, pratinjau pengelola, serta perlindungan versi terbit/ditugaskan dari penyuntingan.
- **Penugasan dan pengerjaan peserta**: Penugasan versi terbit ke pendaftar terverifikasi, petunjuk ujian, timer server-side, *autosave* jawaban berbasis nomor `revision`, serta submit dan finalisasi batas waktu.
- **Rekap hasil dan kewajiban tes**: Rekap/detail hasil hanya dapat dilihat oleh Admin/Superadmin (nilai tidak ditampilkan ke peserta); Superadmin dapat mengelola aturan kewajiban tes prospektif (`ppdb_exam_requirements`) berdasarkan tahun ajaran serta cakupan gelombang/jalur.

### Manajemen Siswa, Wali Kelas, dan Pembayaran SPP
- **Manajemen siswa**: Daftar dan detail siswa hasil konversi PPDB, pindah rombongan belajar dengan pengecekan kapasitas (`TransferStudentClassroom`), dan pembaruan status akademik (`active`/`inactive`) terpisah dari status aktif akun.
- **Pemantauan wali kelas**: Guru melihat kelas yang diampu (termasuk penugasan kelas historis) beserta status tagihan SPP siswa secara *read-only*.
- **Tagihan & pembayaran SPP**: Generate tagihan massal idempoten dan manual (`GenerateSppBills`), pencatatan pembayaran multi-bulan tanpa cicilan (`RecordSppPayment`) dengan nomor kwitansi `KW/{YYYY}/{MM}/{seq4}`, metode `cash`/`transfer`/`qris`, bukti bayar opsional di disk privat, serta fitur pembatalan (`VoidSppPayment`) khusus Superadmin.

### Laporan PDF/Excel, Konten, Master Data, dan Dashboard
- **Dokumen PDF** (`barryvdh/laravel-dompdf`): Bukti pendaftaran PPDB (A4 portrait) dan kwitansi pembayaran SPP (A5 landscape).
- **Laporan Excel** (`maatwebsite/excel`): Rekap pembayaran SPP, rekap tunggakan per kelas/bulan, rekap pendaftar PPDB, dan laporan multi-sheet per siswa.
- **Dashboard berbasis peran**: Kartu statistik, daftar aktivitas terkini, serta grafik Chart.js (v4.5.1 via CDN) untuk pendaftar per gelombang/jalur dan pemasukan SPP bulanan disertai tabel fallback.
- **Manajemen konten & master data**: CRUD profil madrasah, galeri, berita/pengumuman, pengguna, guru, tahun ajaran, kelas, gelombang, jalur, kuota, dan tarif SPP.

---

## 4. Role dan Hak Akses Pengguna

Autentikasi menggunakan email dan kata sandi. Rute registrasi bawaan Breeze (`/register`) dinonaktifkan sehingga pendaftaran calon siswa hanya dilakukan melalui `/ppdb/daftar`.

| Role | Cakupan Akses Utama | Pembatasan Penting |
|---|---|---|
| **Superadmin** (`superadmin`) | Akses penuh operasional Admin, CRUD akun pengguna dan data guru, master data (tahun ajaran, kelas, gelombang, jalur, kuota, tarif SPP), profil madrasah, galeri, aturan kewajiban tes seleksi PPDB, serta pembatalan (`void`) pembayaran SPP. | Tidak dapat menghapus akun miliknya sendiri; penghapusan data yang masih direferensikan ditolak oleh `MasterDataGuard`. |
| **Admin / Staf TU** (`admin`) | Verifikasi berkas dan keputusan PPDB, penugasan tes seleksi dan melihat hasil tes, manajemen siswa dan pindah kelas, generate tagihan dan pencatatan pembayaran SPP, laporan dan ekspor Excel, serta pengelolaan berita/pengumuman. | Tidak dapat mengelola akun pengguna/guru, mengubah master data, mengatur kewajiban tes seleksi, atau melakukan *void* pembayaran. |
| **Guru** (`guru`) | Dashboard guru, daftar kelas yang diampu (termasuk penugasan historis), daftar siswa per kelas, dan rincian status SPP siswa. | Akses bersifat *read-only*; tidak memiliki akses modul PPDB, tes seleksi, maupun transaksi SPP. |
| **Siswa Pendaftar** (`siswa`, sebelum konversi) | Dashboard status PPDB, edit biodata (saat `pending_documents` atau `revision`), unggah/perbaikan berkas privat, kirim verifikasi, unduh bukti pendaftaran PDF (setelah submit), serta mengerjakan tes seleksi yang ditugaskan. | Diblokir dari menu profil akademik dan SPP oleh middleware `student.active`; hanya dapat mengakses data dan berkas miliknya sendiri. |
| **Siswa Aktif** (`siswa`, memiliki record `students`) | Seluruh akses dasar akun siswa ditambah menu profil akademik, kartu tagihan SPP bulanan, riwayat pembayaran, dan unduh kwitansi PDF milik sendiri. | Akses bersifat *read-only* terhadap data keuangan dan tidak dapat mengunduh kwitansi yang berstatus *void*. |

Pengalihan setelah login diarahkan berdasarkan role melalui konfigurasi middleware di `bootstrap/app.php` dan rute `/dashboard`: `superadmin`/`admin` ke `/admin`, `guru` ke `/guru`, dan `siswa` ke `/siswa`.

---

## 5. Teknologi yang Digunakan

Berdasarkan `composer.json`, `package.json`, dan konfigurasi aplikasi:
- **Backend**: PHP `^8.3`, Laravel Framework `^13.17`, Laravel Breeze `^2.4`
- **Frontend**: Blade Templates, Tailwind CSS `^4.3.3` (`@tailwindcss/postcss`, `@tailwindcss/forms`), Alpine.js `^3.4.2`, Vite `^8.0.0`, Chart.js (CDN v4.5.1 pada dashboard admin)
- **PDF & Spreadsheet**: `barryvdh/laravel-dompdf` (`^3.1`), `maatwebsite/excel` (`^4.0`)
- **Database**: MySQL / MariaDB (pengembangan lokal Laragon), SQLite `:memory:` (`phpunit.xml` untuk pengujian otomatis terisolasi)
- **Pengujian & Kualitas Kode**: PHPUnit `^12.5.12`, Laravel Pint `^1.27`, Node.js built-in test runner (`node --test`)

---

## 6. Persyaratan Instalasi

Pastikan perangkat lunak dan ekstensi berikut tersedia di lingkungan lokal:
- **PHP 8.3 atau lebih baru** dengan ekstensi: `pdo_mysql`, `pdo_sqlite` (untuk test suite), `mbstring`, `openssl`, `tokenizer`, `xml`/`dom`, `ctype`, `json`, `bcmath`, `fileinfo`, `zip`, `gd`, dan `intl` (opsional namun disarankan untuk pemformatan kalender Hijriah utama; tersedia fallback manual).
- **Composer 2.x**
- **Node.js dan npm**
- **MySQL 8.0+ atau MariaDB 10.6+** (misalnya melalui Laragon)

---

## 7. Panduan Konfigurasi Lokal dengan Laragon

1. **Clone repository** ke direktori web Laragon (misalnya `D:\laragon\www\sia-elearning-mts`):
   ```powershell
   git clone <url-repository> sia-elearning-mts
   cd sia-elearning-mts
   ```
2. **Pasang dependensi backend dan frontend** menggunakan lockfile yang tersedia:
   ```powershell
   composer install
   npm ci
   ```
3. **Siapkan aset frontend**:
   ```powershell
   npm run build
   ```
4. **Konfigurasi Laragon**:
   - Jalankan service **Apache/Nginx** dan **MySQL** di Laragon (`127.0.0.1:3306`).
   - Pastikan *document root* virtual host mengarah ke folder `public/`.
   - Buat database MySQL kosong baru khusus lingkungan pengembangan lokal (misalnya `sia_elearning_mts`).
5. **Tautkan penyimpanan publik** (untuk logo sekolah, foto guru, galeri, dan gambar berita):
   ```powershell
   php artisan storage:link
   ```
   Tautan `public/storage` hanya mengarah ke `storage/app/public`, sedangkan berkas privat PPDB dan bukti SPP tetap terisolasi di `storage/app/private`.

---

## 8. Konfigurasi Environment Menggunakan `.env.example`

1. Salin berkas templat environment:
   ```powershell
   Copy-Item .env.example .env
   ```
2. Buat `APP_KEY` untuk instalasi baru (jangan mengganti `APP_KEY` pada instalasi yang sudah menyimpan data terenkripsi):
   ```powershell
   php artisan key:generate
   ```
3. Sesuaikan nilai konfigurasi di `.env` melalui editor lokal tanpa pernah memasukkan `.env` ke kontrol versi:
   - `APP_URL`: sesuaikan dengan URL lokal Laragon atau `http://127.0.0.1:8000`.
   - `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai kredensial MySQL lokal Anda.
   - `MAIL_MAILER`: default `log` pada `.env.example`; sesuaikan hanya jika menguji pengiriman email di lingkungan terisolasi.

---

## 9. Panduan Migration pada Database Kosong atau Lingkungan Terisolasi

1. Pastikan konfigurasi database mengarah ke **database kosong terisolasi** dan tidak ada *config cache* lama yang mengarah ke database lain:
   ```powershell
   php artisan config:clear
   ```
2. Jalankan migrasi skema database:
   ```powershell
   php artisan migrate
   ```
3. **Seeder pengembangan (opsional, khusus lingkungan terisolasi)**:
   - `DatabaseSeeder` memanggil `SchoolProfileSeeder`, `UserSeeder`, `AcademicDataSeeder`, `AnnouncementSeeder`, dan `ExampleStudentSeeder` secara idempoten untuk kebutuhan pengembangan/demo lokal.
   - Isi `DEMO_SEEDER_PASSWORD` di `.env` lokal dengan password baru minimal 12 karakter. Jangan gunakan password lama atau memasukkannya ke Git. Seeder hanya diizinkan pada `APP_ENV=local` atau `testing`; perubahan konfigurasi memerlukan pembaruan config cache.
   - Akun yang sudah ada tidak diperbarui password, role, nama, atau statusnya oleh `UserSeeder`. Gunakan database demo kosong agar data contoh tidak bercampur dengan data nyata.
   - Jalankan hanya pada database pengembangan yang terisolasi:
     ```powershell
     php artisan db:seed
     ```
   - Password demo hanya ditujukan untuk lingkungan pengembangan lokal terisolasi. Mengubah variabel ini tidak merotasi akun yang sudah ada.
4. **Fixture demo R5 terisolasi**:
   - Proyek menyediakan `scripts/r5-demo/prepare.php` dan `scripts/r5-demo/router.php` untuk membuat database MySQL sementara baru (`sia_r5_demo_*`) beserta direktori storage sementara di `%TEMP%` tanpa menyentuh database utama. Panduan lengkap tersedia di [docs/r5-demo-runbook.md](docs/r5-demo-runbook.md).

---

## 10. Cara Menjalankan Aplikasi

- **Melalui Laragon**: Akses virtual host yang diarahkan ke direktori `public/` (pastikan `npm run build` sudah dijalankan).
- **Melalui PHP/Laravel development server**:
  ```powershell
  php artisan serve
  ```
  Jika mengembangkan tampilan CSS/JS secara aktif, jalankan pada terminal terpisah:
  ```powershell
  npm run dev
  ```
- **Scheduler tes seleksi PPDB**: Command `ppdb:expire-exams` terdaftar berjalan setiap menit di `routes/console.php`. Untuk pengujian jadwal secara lokal tanpa mengandalkan *fallback* saat attempt diakses, gunakan:
  ```powershell
  php artisan schedule:work
  ```

---

## 11. Cara Menjalankan Pengujian PHP dan Node

`phpunit.xml` mengatur lingkungan pengujian terisolasi (`APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `DB_URL` kosong, serta driver cache/session/mail `array`). Sebelum menjalankan suite pengujian, pastikan tidak ada cache konfigurasi yang mengarah ke database utama.

- **Suite pengujian PHP penuh**:
  ```powershell
  php artisan config:clear
  php artisan test --compact
  ```
- **Suite pengujian JavaScript (Node test runner)**:
  ```powershell
  node --test tests/js/confirm-dialog.test.mjs tests/js/page-loader.test.mjs tests/js/sidebar-scroll.test.mjs
  ```
- **Pemeriksaan format kode, build aset, dan kebersihan patch**:
  ```powershell
  vendor/bin/pint --test
  npm run build
  git diff --check
  ```

---

## 12. Penjelasan Modul Tes Seleksi PPDB

Modul Tes Seleksi PPDB dibangun secara bertahap pada fase **R1–R4** tanpa mengubah alur manual verifikasi berkas sebagai fondasi seleksi:

- **Skema dan Integritas Data (R1)**: Menambahkan 8 tabel utama (`ppdb_exam_packages`, `ppdb_exam_versions`, `ppdb_exam_questions`, `ppdb_exam_options`, `ppdb_exam_assignments`, `ppdb_exam_attempts`, `ppdb_exam_answers`, `ppdb_exam_requirements`) dengan FK komposit opsi–soal serta tabel idempotensi `ppdb_exam_package_requests` (R2).
- **Manajemen Paket, Versi, dan Soal (R2)**: Admin dan Superadmin mengelola paket tes, membuat versi `draft`, mengatur durasi, menyusun soal pilihan ganda (`A`–`D` dengan 1 jawaban benar), meninjau pratinjau beserta kunci, lalu menerbitkan versi. Versi `published` atau yang sudah ditugaskan dikunci dari pengeditan, sementara pembaruan paket, durasi, dan soal memeriksa *fingerprint* isi dalam transaksi terkunci untuk mencegah penimpaan formulir lama.
- **Pengerjaan Tes oleh Peserta (R3)**: Peserta yang berstatus `waiting_verification` dengan berkas wajib disetujui dapat memulai penugasan miliknya satu kali. Timer dikendalikan oleh server (`started_at`, `expires_at`), jawaban disimpan otomatis per soal menggunakan mekanisme `revision` anti-konflik antar-tab, dan skor server-side (`benar / jumlah soal × 100`, dibulatkan 2 desimal) dihitung saat submit atau kedaluwarsa tanpa ditampilkan kepada peserta.
- **Penugasan, Hasil, dan Kewajiban Tes (R4)**: Admin/Superadmin menugaskan versi terbit pada halaman detail pendaftar dan meninjau rekap maupun detail hasil setelah attempt selesai. Superadmin dapat membuat dan mengaktifkan aturan kewajiban tes (`ppdb_exam_requirements`) secara prospektif untuk cakupan tahun ajaran, gelombang, dan/atau jalur tertentu tanpa tumpang tindih cakupan aktif. `ConvertRegistrationToStudent` memeriksa pemenuhan tes wajib sebelum konversi siswa, sementara keputusan diterima/ditolak tetap dilakukan secara manual oleh panitia tanpa nilai ambang otomatis.

---

## 13. Penjelasan Pembayaran SPP dan Dokumen PDF/Excel

### Siklus Tagihan dan Pembayaran SPP
- **Tagihan 12 Bulan**: Periode tahun ajaran dibatasi 12 bulan Juli–Juni (`GenerateSppBills`), jatuh tempo tanggal 1 setiap bulan. Tagihan otomatis dibuat saat konversi pendaftar diterima atau melalui fitur generate massal/manual yang idempoten (`unique(student_id, month, year)`).
- **Pembayaran Multi-Bulan**: Admin/Superadmin memilih tagihan `unpaid` untuk dilunasi sekaligus dalam satu kwitansi tanpa cicilan (`RecordSppPayment`). Transaksi menggunakan `lockForUpdate()` pada anchor migrasi, data siswa, dan baris tagihan guna mencegah pembayaran ganda. Nomor kwitansi berformat `KW/{YYYY}/{MM}/{seq4}` (`ReceiptNumberGenerator`), dengan pilihan metode `cash`, `transfer`, atau `qris` serta unggahan bukti opsional ke disk privat `local`.
- **Pembatalan (Void)**: Khusus Superadmin dapat membatalkan pembayaran sah dengan alasan wajib maksimal 500 karakter (`VoidSppPayment`). Status tagihan terkait dikembalikan menjadi `unpaid` (`spp_payment_id = null`), sedangkan record pembayaran tetap tersimpan sebagai arsip (`voided_at`, `voided_by`, `void_reason`).

### Dokumen PDF dan Ekspor Excel
- **Bukti Pendaftaran PPDB & Kwitansi SPP (`barryvdh/laravel-dompdf`)**:
  - `GeneratePpdbProofPdf`: Kertas A4 portrait, tersedia bagi pemilik registrasi setelah berkas diajukan (`submitted_at` terisi).
  - `GenerateSppReceiptPdf`: Kertas A5 landscape, tersedia untuk siswa pemilik aktif dan Admin/Superadmin apabila pembayaran tidak berstatus *void*.
  - Pengaturan keamanan DomPDF menonaktifkan remote asset (`isRemoteEnabled = false`), PHP (`isPhpEnabled = false`), dan JavaScript (`isJavascriptEnabled = false`), membatasi `chroot` ke direktori font DomPDF, melakukan *snapshot* data terkunci sebelum render, memeriksa ulang status *void* setelah render, serta mengirim header `Cache-Control: private, no-store, max-age=0` dan `X-Content-Type-Options: nosniff`.
- **Ekspor Laporan Excel (`maatwebsite/excel`)**:
  - Terdiri atas `SppPaymentsExport`, `ArrearsExport`, `PpdbRegistrationsExport`, dan `StudentReportExport` (multi-sheet) yang seluruhnya bersumber dari `ReportData` dan `ReportSheet`.
  - Menggunakan *custom value binder* bertipe string eksplisit untuk kolom teks/identifier (NIS, NISN, nomor pendaftaran, nomor kwitansi), format numerik/tanggal eksplisit, dan pemisahan arsip *void* agar berkontribusi `0` pada pemasukan sah.

---

## 14. Struktur Direktori Penting

```text
sia-elearning-mts/
├── app/
│   ├── Enums/                  # Enum status, role, metode pembayaran, kategori berita
│   ├── Exports/                # Kelas ekspor Excel (ReportSheet & 4 export laporan)
│   ├── Helpers/                # HijriHelper (penanggalan Masehi + Hijriah)
│   ├── Http/
│   │   ├── Controllers/        # Admin, Auth, Guru, Siswa, PpdbRegistration, PublicPortal
│   │   ├── Middleware/         # RoleMiddleware, StudentActiveMiddleware, IndonesianAuthMessages
│   │   └── Requests/           # Form Request per modul (Admin, Auth, Content, Exam, MasterData, Ppdb)
│   ├── Models/                 # Model Eloquent domain SIA, PPDB, SPP, dan Tes Seleksi
│   ├── Policies/               # Policy otorisasi modul tes seleksi PPDB
│   └── Services/               # Logika transaksi bisnis, generator nomor, PDF, dan ReportData
├── bootstrap/                  # Konfigurasi aplikasi, middleware alias, dan redirect per role
├── config/                     # Konfigurasi Laravel (database, filesystems, mail, dll.)
├── database/
│   ├── factories/              # Factory model untuk pengujian
│   ├── migrations/             # Migrasi tabel inti SIA/PPDB/SPP dan ekstensi tes R1–R3
│   └── seeders/                # Seeder idempoten untuk pengembangan terisolasi
├── docs/                       # Laporan audit Tahap 17, verifikasi R4, matriks UAT & audit R5
├── resources/
│   ├── css/                    # Token Tailwind v4 & komponen gaya Emerald Academic
│   ├── js/                     # Entrypoint Vite, Alpine components, page-loader, sidebar-scroll, chart
│   └── views/                  # Template Blade (admin, auth, components, errors, guru, pdf, public, siswa)
├── routes/                     # web.php, auth.php, console.php
├── scripts/r5-demo/            # Generator dan router fixture demo R5 terisolasi
└── tests/
    ├── Feature/                # Feature & integration tests PHPUnit
    ├── Unit/                   # Unit tests PHPUnit
    └── js/                     # Node test suites untuk skrip UI
```

---

## 15. Dokumentasi Pengujian dan UAT

Dokumentasi lengkap hasil pemeriksaan dan verifikasi tersedia pada direktori `docs/`:
- [docs/audit-tahap-17.md](docs/audit-tahap-17.md): Audit keamanan, perbaikan baseline tes, hardening otorisasi/CSRF/PDF/Excel, dan pengecekan browser/Poppler Tahap 17.
- [docs/r4-final-verification.md](docs/r4-final-verification.md): Verifikasi penguncian transaksi dan sembilan skenario persaingan dua proses MySQL pada modul penugasan, pengerjaan, aktivasi kewajiban tes, dan penerimaan.
- [docs/r5-uat-matrix.md](docs/r5-uat-matrix.md): Matriks skenario UAT R5 beserta bukti dan metode verifikasi.
- [docs/r5-bug-log.md](docs/r5-bug-log.md): Catatan investigasi dan batasan selama UAT R5.
- [docs/r5-demo-runbook.md](docs/r5-demo-runbook.md): Panduan menjalankan fixture demo R5 pada database MySQL terisolasi.
- [docs/r5-final-audit.md](docs/r5-final-audit.md): Ringkasan keputusan akhir audit R5.

Ringkasan metrik verifikasi akhir R5 berdasarkan dokumen audit:
- **PHPUnit**: **183 tes, 3.244 asersi** lulus (dijalankan pada SQLite `:memory:` terisolasi dengan foreign key aktif).
- **Node.js tests**: **31 tes** lulus (`confirm-dialog`, `page-loader`, `sidebar-scroll`).
- **UAT Matriks R5**: **28 PASS, 0 FAIL, 0 BLOCKED, 2 NOT TESTED** (baris `N01` dan `N06`).
- **Build & Gaya Kode**: `npm run build` (Vite) dan `vendor/bin/pint --test` lulus dalam rangkaian audit R5.

---

## 16. Status Pengembangan dan Kesiapan Operasional

- Seluruh tahapan pengembangan awal (Tahap 1–19, Redesign Emerald Academic) serta rangkaian fitur dan audit **R1–R5 telah selesai** dengan status penutupan **R5 Selesai dengan Catatan** (`docs/r5-final-audit.md`).
- **Kesiapan Kode dan Demo**: Kode aplikasi dan skenario demonstrasi alur utama (PPDB, tes seleksi, penerimaan manual, penomoran NIS, 12 tagihan SPP, pembayaran, void, dan PDF/Excel) **siap dalam cakupan pengujian R5**.
- **Kesiapan Operasional / Produksi**: Aplikasi **belum berstatus *production-ready*** dan **operasional belum siap** sampai konfigurasi server produksi (HTTPS, `APP_DEBUG=false`, manajemen rahasia lingkungan), pemicu scheduler permanen, prosedur backup–restore produksi penuh, serta pengujian beban selesai diverifikasi pada lingkungan target.

---

## 17. Catatan Keamanan dan Keterbatasan

### Kontrol Keamanan yang Diterapkan
- Berkas sensitif (dokumen unggahan PPDB dan bukti pembayaran SPP) disimpan di disk `local` (`storage/app/private`) dan dilayani hanya melalui controller dengan pemeriksaan login serta kepemilikan/role.
- Perlindungan CSRF aktif pada seluruh rute mutasi web, *rate limiting* diterapkan pada login dan pendaftaran PPDB, serta validasi *ownership* diuji pada level server untuk mencegah IDOR.
- Konfigurasi environment (`.env`), dump/backup database lokal, file unggahan pengguna, serta artefak hasil pengujian lokal (`output/`) dikecualikan melalui `.gitignore`.

### Keterbatasan yang Tercatat
- **Scheduler permanen Laragon belum terverifikasi** (`N06: NOT TESTED`): Perintah `ppdb:expire-exams` terdaftar tiap menit, namun pemicu cron/Task Scheduler permanen pada lingkungan Windows/Laragon belum dikonfigurasi dan diuji; saat ini terdapat fallback finalisasi ketika attempt diakses.
- **Backup–restore produksi belum terverifikasi**: Pengujian R5 baru memverifikasi dump/restore database sintetis terisolasi dan salinan storage dengan database demo yang sama, belum mencakup prosedur pemulihan produksi gabungan dan uji *path traversal*.
- **Pengujian seluruh input upload melalui browser belum lengkap** (`N01: NOT TESTED`): Satu unggahan via browser dan empat unggahan lanjutan melalui multipart HTTP terautentikasi serta pengiriman berkas di browser berhasil, namun event *native file chooser* untuk empat input dokumen lanjutan mengalami *timeout* pada alat otomasi browser.
- **Pemeriksaan aksesibilitas dan beban**: Audit keyboard/fokus pada R5 dilakukan berbasis risiko terhadap modal kritis (bukan sertifikasi WCAG menyeluruh; keyboard khusus modal submit ujian belum diuji terpisah), serta belum ada pengujian beban/stres atau audit `EXPLAIN` pada skala data produksi.
- **Rekonstruksi alokasi bulan pada kwitansi void dan jeda render PDF**: Saat pembayaran di-void, relasi `spp_payment_id` pada tagihan dilepas sehingga alokasi bulan historis kwitansi void tidak direkonstruksi ulang. Pencetakan kwitansi PDF memeriksa ulang status void setelah render, namun secara teoretis tetap ada celah sangat singkat sebelum respons terkirim ke klien.

---

## 18. Informasi Proyek Capstone

Proyek ini dikembangkan sebagai proyek **Capstone** Sistem Informasi Akademik untuk **MTsS SA Raudhotut Tholibin Kembaran**, Kecamatan Kembaran, Kabupaten Banyumas, Jawa Tengah.

Dokumen spesifikasi dan perancangan pendukung yang tersedia di dalam repositori:
- `prd.md`: Spesifikasi kebutuhan produk, alur bisnis, aturan hak akses, dan catatan perluasan R1–R4.
- `design.md`: Panduan sistem desain antarmuka (*Emerald Academic* berbasis Tailwind CSS v4, light mode, mobile-first).
- `sia-elearning-mts.txt`: Dokumentasi rancangan use case, activity diagram, ERD 3NF, dan skema DDL MySQL final beserta ekstensi tabel tes R1–R2.
- `progress.md`: Ringkasan historis capaian setiap tahap pengembangan.
- `docs/`: Dokumentasi audit teknis, verifikasi konkurensi MySQL, matriks UAT, dan runbook demonstrasi.
