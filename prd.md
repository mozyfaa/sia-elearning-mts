# PRD — Sistem Informasi Akademik MTs
**Fokus: Portal Publik, PPDB, Pembayaran SPP Bulanan**

> Dokumen acuan untuk AI Agent (Antigravity IDE). Kerjakan **berurutan per fase** (Bagian 9), centang `- [ ]` saat selesai, dan penuhi *Definition of Done* sebelum lanjut. UI/UX mengikuti `design.md`.

## 0. Aturan untuk AI Agent
- Environment **sudah terpasang**; jangan instal ulang / scaffold ulang. Perluas yang ada.
- Fitur E-Learning **dibatalkan**. Jangan membuat fitur di luar dokumen ini (tidak ada kenaikan kelas/kelulusan massal, payment gateway, WhatsApp, email SMTP).
- Kode (tabel, kolom, Model, Controller, Route, variabel) **bahasa Inggris**; semua label UI, pesan validasi, flash message **bahasa Indonesia**.
- Gunakan Form Request untuk validasi, Policy/middleware untuk otorisasi, DB transaction untuk operasi multi-tabel, Eloquent eager loading (hindari N+1).
- Jangan hardcode konten sekolah; ambil dari DB (`school_profiles`, `announcements`).

## 1. Ruang Lingkup
| Modul | Isi |
|---|---|
| Portal Publik | Beranda, Profil Madrasah, Berita & Pengumuman, Info & Form PPDB |
| PPDB | Pendaftaran online 3 gelombang, kuota per jalur, upload berkas, verifikasi Admin, keputusan, konversi ke siswa aktif |
| SPP | Tagihan bulanan, pencatatan pembayaran manual oleh Admin, riwayat, status lunas/belum, kwitansi PDF, laporan Excel |
| Pendukung | Master data (tahun ajaran, kelas, tarif), manajemen akun, dashboard + grafik per role |

## 2. Kondisi Teknis (Sudah Ada)
Laravel terbaru @ Laragon `D:\laragon\www\sia-elearning-mts`; MySQL `sia_elearning_mts` (terkoneksi & termigrasi); Breeze (Blade + Alpine.js); Tailwind CSS v4 (`@tailwindcss/postcss`); `users.role` enum `admin|guru|siswa` default `siswa`; `User` memakai `#[Fillable(['name','email','password','role'])]`; seeder: `admin@mts.com`, `guru@mts.com`, `siswa@mts.com`.

**Paket tambahan (satu-satunya yang boleh ditambah):** `barryvdh/laravel-dompdf`, `maatwebsite/excel`; Chart.js via CDN. Ekstensi PHP `intl` dipakai untuk tanggal Hijriah (fallback: helper manual jika tidak aktif).

## 3. Role & Hak Akses
Enum `users.role` → `['superadmin','admin','guru','siswa']` (migrasi baru memperbarui enum; seeder ditambah akun `superadmin@mts.com`, akun lain tetap). Daftarkan alias middleware `role:<csv>` di `bootstrap/app.php`.

| Fitur | superadmin | admin (TU) | guru | siswa |
|---|:-:|:-:|:-:|:-:|
| CRUD akun Superadmin/Admin/Guru/Siswa | ✔ | ✘ | ✘ | ✘ |
| Master data: tahun ajaran, kelas/rombel, gelombang, jalur, kuota, tarif SPP | ✔ | ✘ (lihat saja) | ✘ | ✘ |
| Pengaturan Profil Sekolah (nama, logo, kontak, sosmed, visi-misi, dll.) | ✔ | ✘ | ✘ | ✘ |
| Berita/Pengumuman | ✔ | ✔ | ✘ | ✘ |
| Verifikasi berkas, terima/tolak, konversi ke siswa | ✔ | ✔ | ✘ | ✘ |
| Kelola data siswa & penempatan kelas | ✔ | ✔ | ✘ | ✘ |
| Generate tagihan (massal/manual), input pembayaran SPP | ✔ | ✔ | ✘ | ✘ |
| Batalkan (void) pembayaran | ✔ | ✘ | ✘ | ✘ |
| Laporan & export Excel, grafik dashboard | ✔ | ✔ | ✘ | ✘ |
| Daftar siswa kelas yang diampu + status SPP (read-only) | ✔ | ✔ | ✔ (wali kelas, kelasnya saja) | ✘ |
| Status PPDB, upload berkas, bukti pendaftaran PDF (milik sendiri) | – | – | ✘ | ✔ |
| Profil, tagihan, riwayat SPP, kwitansi (milik sendiri, read-only) | – | – | ✘ | ✔ (setelah jadi siswa aktif) |

Aturan tambahan:
- Admin tidak boleh melihat/mengubah akun `superadmin` maupun `admin` lain.
- Wali murid memakai akun siswa (tidak ada role wali).
- Siswa dianggap **aktif** jika punya record `students`. Middleware `student.active` memblokir menu SPP/profil akademik bagi akun `siswa` tanpa record `students` (hanya melihat status PPDB).
- Redirect setelah login: superadmin/admin → `/admin`, guru → `/guru`, siswa → `/siswa`.
- Route register bawaan Breeze dinonaktifkan; pendaftaran hanya lewat form PPDB.

## 4. Skema Database
Konvensi: `id` bigint PK, `timestamps` di semua tabel, FK `constrained()` + `restrictOnDelete` kecuali disebut lain. Uang = `unsignedInteger` (rupiah).

**users (ubah):** `role` enum 4 nilai default `siswa`; tambah `is_active` bool default true, `avatar` string null.

**school_profiles** (satu baris): `name`, `logo` null, `address`, `email`, `phone`, `service_hours`, `social_links` json null, `welcome_message` text, `headmaster_name`, `headmaster_photo` null, `history` text, `vision` text, `mission` text, `org_structure_image` null, `accreditation` string, `treasurer_name` string (tanda tangan kwitansi), `ppdb_requirements` text, `ppdb_flow` text.

**teachers:** `user_id` FK unique, `nip` null, `subject` null, `phone` null, `photo` null, `position` null, `show_on_profile` bool default true.

**academic_years:** `name` (mis. 2026/2027) unique, `start_date`, `end_date`, `is_active` bool. Hanya satu aktif.

**classrooms:** `academic_year_id`, `name` (VII A), `grade_level` tinyint (7/8/9), `homeroom_teacher_id` FK users null, `capacity` unsignedSmallInteger. Unique (`academic_year_id`,`name`).

**ppdb_waves:** `academic_year_id`, `name` (Gelombang 1–3), `start_date`, `end_date`, `is_active` bool.

**ppdb_tracks:** `name` (Reguler/Prestasi/Afirmasi), `code` unique, `requires_kip` bool default false.

**ppdb_quotas:** `ppdb_wave_id`, `ppdb_track_id`, `quota` unsignedSmallInteger. Unique (wave, track).

**spp_tariffs:** `academic_year_id`, `ppdb_wave_id`, `ppdb_track_id`, `amount_per_month`. Unique (year, wave, track).

**ppdb_registrations:**
`user_id` FK unique, `registration_number` unique (`PPDB-{tahun}-{seq4}`), `academic_year_id`, `ppdb_wave_id`, `ppdb_track_id`,
biodata: `full_name`, `nisn` (10), `nik` (16), `family_card_number` (16), `gender` enum(L,P), `birth_place`, `birth_date`, `address`, `phone`,
asal sekolah: `previous_school`, `graduation_year`, `report_average` decimal(5,2) null,
orang tua/wali: `father_name`, `father_job`, `mother_name`, `mother_job`, `guardian_name` null, `guardian_phone`,
proses: `status` enum(`pending_documents`,`waiting_verification`,`revision`,`accepted`,`rejected`) default `pending_documents`, `admin_note` text null, `decided_by` FK users null, `decided_at` null, `classroom_id` FK null, `submitted_at` null.

**ppdb_documents:** `ppdb_registration_id` (cascade), `type` enum(`birth_certificate`,`family_card`,`diploma`,`photo`,`kip`,`report_card`), `file_path`, `original_name`, `status` enum(`pending`,`approved`,`rejected`) default `pending`, `note` null. Unique (registration, type).
Wajib: `birth_certificate`, `family_card`, `diploma`, `photo`, `report_card`; `kip` wajib jika jalur `requires_kip`.

**students:** `user_id` FK unique, `ppdb_registration_id` FK null, `nis` unique, `nisn`, `nik` null, `full_name`, `gender`, `birth_place`, `birth_date`, `address`, `phone`, `father_name`, `mother_name`, `guardian_name` null, `guardian_phone`, `classroom_id`, `entry_academic_year_id`, `ppdb_wave_id` null, `ppdb_track_id` null, `status` enum(`active`,`inactive`) default `active`.
Biodata disalin dari pendaftaran saat konversi.

**spp_bills:** `student_id`, `academic_year_id`, `month` tinyint, `year` smallint, `amount`, `due_date`, `status` enum(`unpaid`,`paid`) default `unpaid`, `paid_at` null, `spp_payment_id` FK null. Unique (`student_id`,`month`,`year`) → generate idempoten.

**spp_payments:** `receipt_number` unique (`KW/{YYYY}/{MM}/{seq4}`), `student_id`, `total_amount`, `method` enum(`cash`,`transfer`,`qris`), `paid_at` date, `proof_path` null, `note` null, `received_by` FK users, `voided_at` null, `voided_by` FK null, `void_reason` null.
Satu pembayaran dapat mencakup banyak tagihan (via `spp_bills.spp_payment_id`).

**announcements:** `title`, `slug` unique, `excerpt`, `content` longText, `image` null, `category` enum(`berita`,`pengumuman`), `is_important` bool (label emas), `is_published` bool, `published_at` null, `author_id` FK users.

**gallery_items:** `title`, `image`, `sort_order`.

Status tampilan SPP (turunan, bukan kolom): `paid` → Lunas; `unpaid` & `due_date` ≥ hari ini → Belum Lunas; `unpaid` & `due_date` < hari ini → Menunggak.

## 5. Relasi Utama
`User 1-1 Teacher`, `User 1-1 PpdbRegistration`, `User 1-1 Student`, `Student 1-1 PpdbRegistration`, `Classroom N-1 AcademicYear`, `Classroom N-1 User(homeroom)`, `Student N-1 Classroom`, `Student 1-N SppBill`, `SppPayment 1-N SppBill`, `PpdbRegistration 1-N PpdbDocument`, `PpdbWave 1-N PpdbQuota/SppTariff`.

## 6. Alur Bisnis

### 6.1 Pendaftaran PPDB
1. Publik membuka `/ppdb` (syarat, alur, jadwal, kuota tersisa). Tombol "Daftar PPDB" aktif hanya jika ada gelombang `is_active` dan tanggal hari ini dalam rentang; jika tidak, tampilkan pesan "Pendaftaran belum dibuka/ditutup".
2. **Tanpa login**, pendaftar mengisi form (biodata, asal sekolah, orang tua/wali, pilih jalur) **plus email & password**. Gelombang diambil otomatis dari gelombang aktif.
3. Satu transaksi: buat `users` (role `siswa`), buat `ppdb_registrations` (status `pending_documents`, nomor pendaftaran otomatis), login otomatis, redirect ke dashboard siswa.
4. Login selanjutnya memakai **email** + password.
5. Pendaftar mengunggah berkas di dashboard. Biodata masih bisa diedit saat status `pending_documents` atau `revision`.
6. Setelah semua berkas wajib terunggah → tombol "Kirim untuk Verifikasi" → status `waiting_verification`, `submitted_at` terisi.

### 6.2 Verifikasi & Keputusan (Admin/Superadmin)
1. Daftar pendaftar dengan filter gelombang, jalur, status, pencarian nama/nomor.
2. Detail: biodata + pratinjau tiap berkas. Per berkas: Setujui / Tolak (+ catatan).
3. Ada berkas ditolak → tombol "Minta Perbaikan" → status `revision`; pendaftar mengunggah ulang berkas ditolak (status berkas kembali `pending`) lalu mengirim ulang.
4. Semua berkas disetujui → Admin memilih:
   - **Tolak** (catatan opsional) → `rejected`.
   - **Terima & Jadikan Siswa** (wajib pilih kelas) → satu tombol, lihat 6.3.
5. Kuota: penerimaan ditolak sistem jika jumlah `accepted` pada (gelombang, jalur) sudah mencapai kuota (pesan jelas; Superadmin dapat menaikkan kuota).
6. Hasil langsung tampil di dashboard pendaftar (badge status + catatan). Tidak ada daftar ulang.

### 6.3 Konversi Otomatis (satu transaksi DB)
1. Set registrasi `accepted`, `classroom_id`, `decided_by`, `decided_at`.
2. Buat `students` (salin biodata, `user_id` sama, `nis` otomatis).
3. Format NIS: `{4 digit tahun mulai tahun ajaran}{urut 4 digit}` (contoh `20260001`); urutan dihitung dalam transaksi dengan lock; isolasi dalam satu service class `NisGenerator` agar mudah diganti.
4. Generate tagihan SPP untuk seluruh bulan tahun ajaran tujuan memakai `spp_tariffs` (wave+track siswa). Jika tarif belum ada → transaksi dibatalkan dengan pesan "Tarif SPP belum diatur".
5. Akun otomatis menjadi siswa penuh (menu Tagihan & Riwayat SPP terbuka).

### 6.4 Tagihan SPP
- Default tahun ajaran **Juli–Juni = 12 bulan**; bulan tagihan diturunkan dari `start_date`–`end_date` tahun ajaran.
- Jatuh tempo **tanggal 1** tiap bulan; tanpa denda.
- **Generate massal** (Admin/Superadmin, per tahun ajaran): buat tagihan semua siswa aktif yang belum punya tagihan bulan tersebut; nominal dari tarif sesuai wave+track siswa. Idempoten.
- **Generate manual**: satu siswa, pilih bulan; nominal default dari tarif, boleh diedit.
- Tagihan berstatus `paid` tidak bisa dihapus/diubah nominalnya.

### 6.5 Pembayaran SPP (pencatatan manual)
1. Pembayaran terjadi di luar sistem (tunai/transfer/QRIS). Admin TU menginput di sistem.
2. Form: cari siswa (NIS/nama) → daftar tagihan `unpaid` (checklist, boleh beberapa bulan sekaligus, **tanpa cicilan**; total = jumlah tagihan terpilih) → metode (Tunai/Transfer/QRIS), tanggal bayar (default hari ini), catatan, foto bukti (opsional).
3. Transaksi: lock tagihan, tolak jika sudah `paid`, buat `spp_payments` + nomor kwitansi, set tagihan `paid` + `paid_at` + `spp_payment_id`.
4. Void (Superadmin saja, alasan wajib): `voided_at` terisi, tagihan terkait kembali `unpaid`; kwitansi void tidak bisa dicetak.
5. Siswa/wali: read-only — kartu tagihan per bulan (Lunas/Belum Lunas/Menunggak), riwayat pembayaran, unduh kwitansi (hanya milik sendiri).
6. Guru wali kelas: daftar siswa kelasnya + status SPP per bulan, read-only.

### 6.6 Dokumen PDF
- **Kwitansi SPP** (dompdf): kop (logo, nama, alamat, kontak dari `school_profiles`), nomor kwitansi, nama siswa, NIS, kelas, rincian bulan, total, metode, tanggal, nama penerima, area tanda tangan + nama bendahara (`treasurer_name`), keterangan "Stempel".
- **Bukti Pendaftaran PPDB**: nomor pendaftaran, biodata ringkas, jalur, gelombang, status, tanggal cetak.

### 6.7 Laporan (Excel via maatwebsite/excel)
- Rekap pembayaran SPP (filter rentang tanggal, metode, kelas).
- Daftar tunggakan per kelas/bulan.
- Rekap pendaftar PPDB (filter gelombang, jalur, status).
- Laporan per siswa dapat dilihat di halaman detail siswa (tabel) dan diekspor Excel.

### 6.8 Dashboard
| Role | Isi |
|---|---|
| superadmin/admin | Kartu: siswa aktif, guru, rombel, pendaftar PPDB tahun ini, tunggakan, pemasukan bulan ini. Grafik Chart.js: pendaftar per gelombang/jalur; pemasukan SPP per bulan. Aktivitas terbaru. |
| guru | Kelas yang diampu, jumlah siswa, ringkasan tunggakan per kelas. |
| siswa (pendaftar) | Status PPDB, kelengkapan berkas, aksi berikutnya. |
| siswa (aktif) | Ringkasan tagihan bulan ini, total tunggakan, pembayaran terakhir. |

### 6.9 Portal Publik
- **Beranda:** hero + CTA "Daftar PPDB", statistik realtime (siswa aktif, guru, rombel, pendaftar PPDB tahun ini + akreditasi dari profil), sambutan, alur PPDB singkat, berita terbaru, galeri, kontak/footer.
- **Profil Madrasah:** sejarah, visi-misi, struktur organisasi, daftar guru (`show_on_profile`).
- **Berita & Pengumuman:** daftar (paginasi, filter kategori) + detail (`/berita/{slug}`), hanya yang `is_published`.
- **Info PPDB:** syarat, alur, jadwal gelombang, kuota, tombol ke form.
- Header menampilkan tanggal Masehi + Hijriah. Sapaan "Assalamu'alaikum" di sambutan beranda dan dashboard.
- SEO dasar: `<title>`, meta description, Open Graph, canonical, `sitemap` sederhana opsional; HTML semantik. **Mobile-first.**

## 7. Peta Route
| Area | Prefix / Middleware | Route inti |
|---|---|---|
| Publik | – | `/`, `/profil`, `/berita`, `/berita/{slug}`, `/ppdb`, `/ppdb/daftar` (GET/POST) |
| Auth | Breeze (tanpa register) | login, logout, reset password, `/dashboard` (redirect per role) |
| Admin & Superadmin | `/admin` `auth, role:superadmin,admin` | dashboard, `ppdb/registrations` (index, show, documents verify, request-revision, accept, reject), `students`, `spp/bills` (index, generate, store), `spp/payments` (index, create, store, show, receipt), `reports/*`, `announcements` |
| Superadmin saja | `/admin` `role:superadmin` | `users`, `teachers`, `academic-years`, `classrooms`, `ppdb-waves`, `ppdb-tracks`, `ppdb-quotas`, `spp-tariffs`, `school-profile`, `gallery`, `spp/payments/{id}/void` |
| Guru | `/guru` `role:guru` | dashboard, `classes`, `classes/{classroom}` (siswa + status SPP) |
| Siswa | `/siswa` `role:siswa` | dashboard, `ppdb` (status, documents upload/replace, submit, edit biodata, bukti PDF), `profile`, `spp`, `spp/payments/{payment}/receipt` (`spp` dan `profile` ditambah middleware `student.active`) |

Otorisasi tambahan via Policy: siswa hanya akses data miliknya; guru hanya kelas dengan `homeroom_teacher_id` = dirinya.

## 8. Validasi & Berkas
- Email unik; password min 8 + konfirmasi; `nisn` 10 digit & unik di registrasi; `nik`, `family_card_number` 16 digit; `birth_date` sebelum hari ini; telepon format Indonesia (`08…`/`+62…`).
- Upload berkas PPDB: `jpg,jpeg,png,pdf`, maks 2 MB; `photo` hanya `jpg,jpeg,png`. Bukti pembayaran: `jpg,jpeg,png,pdf`, maks 2 MB. Gambar berita/logo: `jpg,jpeg,png,webp`, maks 2 MB.
- Penyimpanan lokal Laravel. **Berkas sensitif (berkas PPDB, bukti bayar) di disk `local` (privat)** dan disajikan lewat route terotorisasi (pemilik/admin); **aset publik (logo, gambar berita, galeri, foto guru/avatar) di disk `public`** (symlink `storage:link`). Nama file diacak.
- Pesan validasi dan flash dalam bahasa Indonesia.
- Notifikasi hanya di dalam aplikasi: flash/toast + badge status. Tanpa email/WhatsApp.

## 9. Tahapan Eksekusi

### Fase 1 — Skema Database, Migrasi, Model & Seeder
- [x] Migrasi pembaruan enum `users.role` (+ `is_active`, `avatar`); `User` & seeder memakai 4 role
- [x] Migrasi semua tabel Bagian 4 dengan FK, unique, index
- [x] Model + relasi + casts (`Student`, `PpdbRegistration`, `PpdbDocument`, `SppBill`, `SppPayment`, dll.), accessor status SPP turunan
- [x] Enum PHP / konstanta untuk status & metode bayar (label Indonesia)
- [x] `NisGenerator`, `RegistrationNumberGenerator`, `ReceiptNumberGenerator` (service class)
- [x] `DatabaseSeeder` idempoten (`updateOrCreate`): 4 akun (`superadmin@mts.com`, `admin@mts.com`, `guru@mts.com`, `siswa@mts.com`), 1 tahun ajaran aktif, kelas VII–IX, 3 gelombang, 3 jalur, kuota & tarif contoh, profil sekolah placeholder (nama "MTs Harapan Bangsa"), beberapa berita, `siswa@mts.com` memiliki record `students` + tagihan
- **DoD:** semua tabel & relasi ada; seeder dapat dijalankan berulang tanpa duplikasi; keempat akun tersedia; `guru@mts.com` menjadi wali satu kelas; enum role tidak menghilangkan data lama.

### Fase 2 — Layout, Middleware Role & Portal Publik
- [x] Token Tailwind v4 + komponen CSS sesuai `design.md`; font Plus Jakarta Sans
- [x] Layout publik (navbar sticky emerald + hamburger Alpine, footer) dan layout dashboard (sidebar collapsible + topbar)
- [x] Middleware `role`, `student.active`; redirect login per role; Breeze register dinonaktifkan
- [x] Menu sidebar per role (lihat `design.md`)
- [x] Halaman publik: Beranda, Profil, Berita (daftar+detail), Info PPDB, dinamis dari DB; statistik realtime; header tanggal Masehi+Hijriah; SEO meta
- [x] CRUD Superadmin: `school-profile`, `announcements` (Admin juga), `gallery`
- **DoD:** setiap role masuk ke dashboard yang benar dan ditolak (403) pada area role lain; halaman publik tampil benar di lebar 360px dan desktop; konten berubah setelah diedit lewat dashboard; tidak ada teks sekolah yang hardcode.

### Fase 3 — Modul PPDB & Konversi Siswa
- [x] CRUD master (Superadmin): tahun ajaran, kelas, gelombang, jalur, kuota
- [x] Form pendaftaran publik (Bagian 6.1) membuat user + registrasi dalam satu transaksi, auto-login
- [x] Dashboard siswa-pendaftar: status, edit biodata, upload/ganti berkas (disk privat), submit verifikasi, bukti pendaftaran PDF
- [x] Panel Admin: daftar + filter, detail, verifikasi per berkas, minta perbaikan, tolak, "Terima & Jadikan Siswa" (pilih kelas)
- [x] `ConvertRegistrationToStudent` service (Bagian 6.3) dengan pengecekan kuota dan tarif
- [x] CRUD/daftar data siswa (Admin) + pindah kelas
- **DoD:** alur end-to-end pendaftar → verifikasi → diterima menghasilkan siswa dengan NIS unik, kelas, dan tagihan terbentuk; pendaftar ditolak/perlu revisi melihat catatan di dashboard; kuota penuh memblokir penerimaan; pendaftar tidak dapat membuka menu SPP; siswa lain tidak bisa mengakses berkas pendaftar.

### Fase 4 — Modul Pembayaran SPP Bulanan
- [x] CRUD tarif SPP (matriks tahun ajaran × gelombang × jalur)
- [x] Generate tagihan massal (idempoten) & manual
- [x] Form input pembayaran multi-bulan + metode + bukti opsional (transaksi + lock)
- [x] Riwayat pembayaran, detail, void (Superadmin)
- [x] Halaman siswa: kartu tagihan per bulan (Lunas/Belum Lunas/Menunggak), riwayat, unduh kwitansi PDF
- [x] Halaman guru: kelas diampu + status SPP read-only
- **DoD:** membayar 3 bulan sekaligus membuat satu kwitansi berisi 3 bulan; bulan yang sama tidak bisa dibayar dua kali; generate ulang tidak menggandakan tagihan; siswa hanya melihat/unduh miliknya; guru hanya melihat kelasnya dan tidak punya aksi ubah; kwitansi void tidak dapat dicetak.

### Fase 5 — Dashboard Grafik, Cetak PDF/Excel & Final Polish
- [x] Dashboard per role (Bagian 6.8) dengan Chart.js (CDN)
- [x] Export Excel: rekap pembayaran, tunggakan per kelas, rekap pendaftar PPDB
- [x] Penyempurnaan kwitansi & bukti pendaftaran (kop, format rupiah `Rp 150.000`, tanggal Indonesia)
- [x] Polish UI: empty state, loading/disabled state tombol, konfirmasi aksi destruktif, toast konsisten, tabel responsif, error page 403/404 bertema
- [x] Audit akses (Policy), N+1, indeks DB, pesan validasi Indonesia
- **DoD:** seluruh checklist Fase 1–4 lulus; grafik menampilkan data nyata; ketiga export menghasilkan file Excel valid dengan filter berfungsi; semua halaman terpakai pada layar 360px tanpa scroll horizontal pada halaman (tabel lebar scroll di dalam kontainer); tidak ada route yang dapat diakses role yang tidak berhak.

## 10. Asumsi Default (ubah di sini jika perlu)
- Login pendaftar/siswa memakai **email** (default Breeze); NISN disimpan di data registrasi.
- Metode seleksi: verifikasi berkas + keputusan Admin (nilai rapor hanya dicatat, bukan otomatis).
- Hasil PPDB tampil ke pendaftar segera saat keputusan dibuat.
- Tarif SPP satu nominal per (tahun ajaran, gelombang, jalur); tanpa diskon tambahan.
- Pengeluaran/kas keluar, kenaikan kelas, dan kelulusan massal **di luar lingkup**.
- Berita/pengumuman dikelola Superadmin dan Admin; profil sekolah & master data hanya Superadmin.
- Export laporan = Excel; PDF hanya untuk kwitansi dan bukti pendaftaran.


## Perluasan R1 — Fondasi Tes Seleksi PPDB

Perluasan ini menyiapkan fondasi tes pilihan ganda untuk pengembangan seleksi PPDB; alur verifikasi berkas dan keputusan manual pada Bagian 6.1–6.3 tetap berlaku. R1 tidak mengubah lima status registrasi, keputusan diterima/ditolak, konversi siswa, kuota, tarif, NIS, atau tagihan. Nilai tes tidak mengubah status PPDB secara otomatis.

- Paket dapat memiliki beberapa versi bernomor. Setiap penugasan menunjuk versi tertentu; perubahan untuk periode baru menggunakan versi baru. Status versi `draft`, `published`, `archived` terpisah dari status attempt `in_progress`, `submitted`, `expired`. Durasi disimpan per versi dalam menit.
- Soal berupa teks dengan tepat empat opsi A–D dan satu jawaban benar sebelum versi siap diterbitkan. Pemeriksaan kelengkapan tersebut dilakukan pada lapisan aplikasi, bukan diklaim sebagai constraint lintas baris database. Transisi status melalui model menjalankan validasi tersebut; R1 belum membuat workflow publikasi operasional atau tampilan soal.
- Satu registrasi dapat memiliki penugasan pada versi berbeda, tetapi pasangan registrasi dan versi unik. Setiap penugasan paling banyak satu attempt dan setiap soal paling banyak satu jawaban per attempt. R1 tidak membuat penugasan maupun attempt otomatis, timer, submit, penilaian, atau retake.
- Fondasi konfigurasi kewajiban menyimpan cakupan tahun ajaran, tanggal mulai, versi, dan opsi gelombang/jalur serta status aktif. Default tidak aktif; enforcement dan kriteria cakupan operasional belum diaktifkan. Registrasi historis, termasuk yang diterima atau ditolak, tidak otomatis diwajibkan tes.
- Superadmin dan Admin disiapkan untuk mengelola tes; Guru tidak otomatis memperoleh hak mengubah soal, membaca kunci, atau hasil. Siswa hanya berhak melihat penugasan dan attempt milik akun pendaftarnya berdasarkan `ppdb_registrations.user_id`; guest ditolak. Tidak ada route tes baru pada R1. Kunci jawaban harus dipilih secara eksplisit dan disembunyikan dari penyajian siswa pada tahap selanjutnya; penyembunyian serialisasi bukan pengganti otorisasi dan pemilihan field.
- Versi yang diterbitkan atau sudah ditugaskan beserta soal dan opsinya dilindungi melalui jalur model aplikasi. Proteksi event model tidak menjamin immutability untuk raw SQL atau bulk update/delete query builder dan belum menyerialkan perubahan versi dengan penugasan lintas request; FK dan unique database hanya menjamin relasi dan keunikan yang dinyatakan oleh constraint.
- R2 dan tahap berikutnya direncanakan menangani publikasi operasional, penugasan, pengerjaan, batas waktu, penyimpanan jawaban melalui HTTP, submit, penilaian server-side, dan keputusan terpisah tentang aktivasi kewajiban serta integrasi hasil. Semua itu belum diimplementasikan pada R1.

## Implementasi R2 — Manajemen Tes Seleksi PPDB

Admin dan Superadmin aktif dapat mengelola paket, membuat versi draft kosong, mengatur durasi, menambah/mengubah/menghapus soal beserta empat pilihan dan satu kunci, melihat pratinjau, serta menerbitkan versi yang lengkap. Operasi perubahan draft dan publikasi mengunci baris versi dalam transaksi; penerbitan memvalidasi kembali data tersimpan. Versi terbit atau ditugaskan tidak dapat diubah melalui jalur ini. Nomor versi dan urutan soal ditentukan server; pengiriman ulang formulir versi/soal dengan nomor lama ditolak. Guru, siswa dan guest tidak memiliki akses pengelolaan. Penugasan, pengerjaan siswa, timer, scoring dan kewajiban tes tetap belum aktif. Penyalinan soal antarversi belum tersedia; versi baru dimulai kosong. Locking jalur service terkait telah diuji pada MySQL terisolasi; operasi di luar service tetap di luar jaminan.

Finalisasi R2: pembuatan paket menggunakan UUID permintaan dan tabel `ppdb_exam_package_requests`; pengulangan token dengan isi dan pemilik sama mengembalikan paket yang sama, sedangkan penggunaan token untuk isi/pemilik berbeda ditolak. Migration tambahan telah diuji pada SQLite dan MySQL uji terisolasi dan diterapkan pada MySQL lokal setelah persetujuan dan backup. Empat proses serentak pada MySQL uji menghasilkan satu paket. Migration R1 telah diterapkan pada MySQL lokal setelah backup dan preview; jumlah record tabel lama sebelum/sesudah tetap sama. Smoke test read-only Laragon dengan sesi Admin menampilkan empty state; pemeriksaan lebar halaman utama dan editor pada 360/390/768/1280 lulus; sesi Superadmin Laragon dan sebagian interaksi browser masih belum terverifikasi.

Migration idempotensi R2 disetujui dan diterapkan pada MySQL lokal sebagai batch 3 setelah backup sia_elearning_mts_r2_20261205_182558.sql yang terbaca dan lengkap. Jumlah pengguna, registrasi, dokumen, siswa, tagihan, pembayaran serta tabel ujian yang diperiksa tetap sama; tabel permintaan baru kosong. Tes rollback soal lulus pada database terisolasi. Pengujian penuh seluruh interaksi dan akses Superadmin Laragon belum lengkap.

Penutupan R2: editor soal menggunakan sidik isi dan opsi yang diperiksa ulang setelah penguncian versi dan soal; formulir yang kedaluwarsa ditolak sehingga perubahan orang lain tidak tertimpa diam-diam. Uji empat urutan konkurensi pada MySQL terisolasi mengamati lock wait: dua edit menghasilkan satu penolakan konflik, edit sebelum publish tersimpan sebelum validasi, dan publish lebih dahulu menolak edit atau publish berikutnya. Jaminan berlaku untuk jalur service R2; perubahan SQL mentah/bulk dan operasi lain yang tidak mengambil lock yang sama berada di luar jaminan. Edit paket dan durasi juga memakai sidik isi yang dibandingkan setelah penguncian baris dalam transaksi; formulir lama ditolak. Empat urutan MySQL terisolasi (paket/paket, durasi/durasi, durasi/publish dan publish/durasi) membuktikan lock wait dan hasil yang konsisten. Sidik isi mendeteksi perbedaan isi saat diperiksa, bukan riwayat perubahan yang kembali ke nilai semula. Browser sintetis menguji konflik dua tab, publikasi dan alur mobile utama; tidak semua interaksi keyboard mobile dan kombinasi viewport/browser telah diverifikasi. R2 selesai; penugasan operasional dan pengerjaan siswa tetap untuk tahap berikutnya.


## Implementasi R3 — Pengerjaan Tes Seleksi PPDB

Akun siswa aktif hanya dapat mengerjakan penugasan milik registrasinya. Attempt baru mensyaratkan registrasi menunggu verifikasi yang telah diajukan, seluruh dokumen wajib disetujui, penugasan berlaku dan versi published. Status final PPDB tidak memulai attempt baru. Membuka petunjuk tidak membuat attempt; lock registrasi dan penugasan serta unique assignment memastikan satu attempt. Tidak ada penugasan atau kewajiban tes otomatis.

Waktu mulai dan batas akhir ditentukan server. Simpan jawaban, submit dan timeout mengunci attempt dalam transaksi; timeout memakai jawaban yang sudah tersimpan. Skor server adalah benar/jumlah soal × 100, dibulatkan dua desimal; nilai dan kunci tidak ditampilkan kepada peserta. Submit dan timeout tidak mengubah keputusan PPDB. Penyimpanan membandingkan revision per jawaban yang bertambah tiap perubahan, termasuk ketika pilihan kembali ke nilai sebelumnya. Migration R3 menambahkan revision dan telah diterapkan pada MySQL lokal sebagai batch 4 setelah backup dan preview; portal menampilkan layanan belum tersedia apabila skema belum siap.

Command ppdb:expire-exams dijadwalkan setiap menit dan aman dipanggil berulang; pengaksesan attempt juga memfinalisasi yang kedaluwarsa. Scheduler sementara pada SQLite terisolasi menjalankan satu siklus: attempt kedaluwarsa difinalisasi, attempt aktif tetap berjalan, dan pengulangan command tidak mengubah hasil. Pemeriksaan proses dan tugas Windows belum menemukan pemicu permanen Laragon; finalisasi otomatis berkelanjutan tanpa request belum terverifikasi dan memerlukan pengoperasian scheduler. Migration R3 telah diuji di SQLite/MySQL terisolasi dan diterapkan pada MySQL utama setelah backup sia_elearning_mts_before_r3_revision_20261211_194652.sql dan preview; kolom, indeks, FK serta jumlah record lama yang diperiksa tetap. R3 selesai dari sisi implementasi; penugasan administratif, pengumuman hasil dan integrasi keputusan tetap R4.


## R4 — Penugasan (checkpoint sebagian)

Admin/Superadmin dapat mengirim penugasan versi terbit melalui kartu detail pendaftar. Service memeriksa eligibility R3 dan melakukan lock registrasi serta versi; pengiriman versi sama idempoten dan versi lain pada paket sama ditolak. Assignment tidak membuat attempt. Rekap dan detail hasil menggunakan skor final R3 tanpa menghitung ulang; hasil aktif tidak diungkap. Superadmin membuat requirement nonaktif dan mengaktifkannya secara eksplisit sebelum tanggal efektif; cakupan NULL berlaku umum, cakupan aktif yang bertumpang tindih ditolak, dan perubahan setelah tanggal efektif ditolak untuk menjaga histori. Registrasi sebelum tanggal efektif tetap opsional. Penerimaan memeriksa assignment dan attempt submitted/expired berskor dalam transaksi konversi; keputusan tetap manual dan tanpa nilai ambang. Lock tahun ajaran menserialisasi aktivasi; lock registrasi melindungi penugasan dan penerimaan. Pengujian MySQL terisolasi mengamati lock pada assignment, submit, aktivasi dan dua penerimaan yang bersaing; hasil akhir menjaga satu siswa dan 12 tagihan. Browser sintetis memeriksa penugasan, pengerjaan, hasil, penerimaan tes wajib dengan skor nol dan penerimaan opsional. Batas pemeriksaan serta matriks lock dicatat di docs/r4-final-verification.md. Scheduler permanen Laragon belum terverifikasi. R4 selesai untuk implementasi dan verifikasi alur utama.
