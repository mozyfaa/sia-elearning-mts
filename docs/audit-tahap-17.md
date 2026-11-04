# Audit Tahap 17 — 5 November 2026

Repository awal: master, HEAD c0677a5 (Tahap 16), working tree dan staging bersih. Hasil Tahap 16 dipertahankan. Tidak ada commit, staging, push, deployment, perubahan konfigurasi rahasia atau mutasi database utama.

## Temuan dan tindakan

| ID | Prioritas | Bukti/reproduksi | Perbaikan dan validasi |
|---|---|---|---|
| F17-01 | P2 tes usang | AuthenticationTest mengharapkan /dashboard, aplikasi mengarahkan /siswa | Tes mengikuti empat enum role dan redirect PRD; menguji URL intended eksternal, pengguna sudah login dan akun inactive. |
| F17-02 | P2 tes usang | Dua RegistrationTest mengharapkan Breeze tersedia, aktual 404/tidak terautentikasi | GET/POST /register harus 404, tidak membuat user; PPDB tetap diuji melalui PpdbApplicantTest. Tidak mengaktifkan registrasi Breeze. |
| F17-03 | P2 fixture | ExampleTest tanpa skema: academic_years tidak tersedia | RefreshDatabase di SQLite memory, halaman publik kosong dan fixture profil/artikel minimal, artikel masa depan/draft 404. Tes dapat dijalankan sendiri. |
| F17-04 | P2 fixture | ProfileTest gagal pada layouts/dashboard: role->label(), role pada model factory null sebelum reload | UserFactory menyertakan default UserRole::SISWA dan is_active=true sesuai DDL. Temuan sebenarnya role, bukan gender seperti dugaan laporan historis. Users tidak memiliki kolom gender; enum/validasi gender tidak diubah. |
| F17-05 | P1 integritas akun | Superadmin dapat DELETE /profile sehingga melewati larangan self-delete di MasterDataGuard | ProfileController menolak penghapusan Superadmin sendiri, dengan lock user dan error bag userDeletion. Tes memastikan akun serta sesi bertahan. |
| F17-06 | P2 penanganan error | Siswa berelasi DELETE /profile: FK menolak, HTTP 500 dan logout terjadi sebelum kegagalan | Hapus model terpisah dalam transaksi; konflik FK menjadi pesan Indonesia; logout hanya setelah sukses. Model auth dipertahankan agar rotasi remember token tidak memasukkan kembali model yang dihapus. ProfileTest tetap menguji penghapusan akun bebas referensi dan password salah. |
| F17-07 | P2 fungsi/N+1 | Kartu paid membandingkan enum dengan string; satu payment dua bulan hanya memiliki satu tautan di bagian riwayat, seharusnya tiga termasuk dua kartu | Blade memakai enum dan menolak payment void; eager loading payment pada tagihan. Tes jumlah tautan sebelum/sesudah, angka paid/unpaid/overdue dibanding laporan. Laravel 13 collection where sudah menormalisasi enum: tidak ditemukan bug total; rumus keuangan tidak diubah. Label diperjelas seluruh periode karena query tidak dibatasi tahun masuk. |
| F17-08 | P2 disclosure/UI | Halaman 403 menampilkan pesan PRIVATE_INTERNAL_ROLE dari exception sintetis | Pesan umum tanpa rincian internal; tes HTTP 403/404/500 dan CSRF 419. Tombol error memakai kelas yang tersedia; 419 mengarahkan ke halaman aman, tidak mengulang POST. APP_DEBUG tidak diubah pada lingkungan utama. |
| F17-09 | P2 JavaScript | Chrome: submitting is not defined saat event submit form void; modal berada di luar x-data induk | Modal masuk cakupan state yang sama, alasan required; confirmDialog memeriksa reportValidity dan tidak menutup form invalid. Tiga tes Node membaca kode aktual; browser ulang tanpa error JS. |
| F17-10 | P2 UI | Tabel kelas guru pada 360px memampatkan header sehingga tinggi berlebihan | Memakai kelas table existing dengan minimum width dan scroll internal; browser tidak overflow. |
| F17-11 | P2 kualitas | Pint global menemukan 45 file format lama | Pengguna memilih merapikan tepat daftar tersebut, termasuk format migration/seeder. AST sebelum/sesudah di-resolve nama/import dan dibandingkan: 45 file, 0 perbedaan semantik. Tidak ada perubahan DDL/algoritma generator atau eksekusi migration pada DB utama. |
| F17-12 | P2 UI | btn-secondary dipakai di view lama tetapi belum didefinisikan | Alias selector ke btn-outline dan minimum tinggi tombol existing; tanpa redesign komponen. |

Semua temuan di atas sudah ditangani. Tidak ditemukan temuan P0 terbukti yang belum ditangani dalam audit ini. Pemeriksaan bukan jaminan bebas seluruh kerentanan atau persetujuan produksi.

## Cakupan keamanan dan integritas yang diperiksa

- AuthenticatedSessionController, LoginRequest, middleware role/student.active, routes/auth/web dan FormRequest: role server-side, akun nonaktif, whitelist field, email/password, rate limit login; tidak ada pengecualian CSRF baru.
- SecurityAuditTest memaksa pemeriksaan CSRF nyata dengan mematikan hanya bypass unit-test pada instance middleware pengujian: tanpa token 419, token sah 200. Tidak mengubah middleware produksi.
- MasterDataTest, PpdbApplicantTest, PpdbDocumentReviewTest, PpdbFinalDecisionTest, GuruClassroomTest, StudentManagementTest, SppOperationsTest, SppVoidTest dan tes PDF/Reports/Dashboard memverifikasi role/IDOR melalui request HTTP, bukan hanya visibilitas tombol.
- Disk local privat terpisah dari public. Upload memvalidasi tipe/ekstensi/ukuran, foto harus image. Path dokumen/proof dipagari prefix pemilik dan pola server, bukan input path. File baru dibersihkan saat rollback; penggantian lama setelah commit. Validasi MIME tidak sama dengan pemeriksaan menyeluruh setiap struktur PDF yang diunggah.
- PpdbApplicant/PpdbDocumentReview/ConvertRegistrationToStudent: ownership, status dan versi, kelengkapan dokumen, kuota, kapasitas termasuk inactive, tarif persis, NIS dan tepat 12 snapshot tagihan; rollback dan anti-konversi ulang diuji.
- GenerateSppBills/RecordSppPayment/VoidSppPayment/NumberSequence/MasterDataGuard/TransferStudentClassroom ditinjau statis: anchor migrasi users konsisten dengan urutan migrasi awal, urutan lock, transaksi/retry, uniqueness, total dari database, anti-pembayaran/void ulang. Tidak mengubah mekanisme keuangan atau penomoran.
- DomPDF: remote/PHP/JS nonaktif, chroot font, logo realpath/MIME/ukuran/data URI, escape output, header privat dan ownership. Kwitansi void ditolak saat snapshot dan setelah render.
- ReportData/ReportSheet/empat export/dashboard: query bersama, tidak join nominal payment berulang, alokasi bill saat filter tahun ajaran, overdue sebelum tanggal acuan, siswa inactive masih berkewajiban, PPDB dihitung per registrasi, identifier/teks XLSX eksplisit dan angka/tanggal numerik, path/filename server, unduhan temporer privat.
- Output Blade dan label Chart.js di-escape; canvas menggunakan agregat saja. Chart.js CDN terpin 4.5.1, tidak ditambah library/endpoint keuangan publik; fallback tabel tetap tersedia.
- Pengulangan query profil sekolah pada layout/logo bersifat konstan. Tidak ditemukan N+1 material yang belum dievaluasi pada jalur yang diuji; tautan payment per kartu siswa menggunakan eager loading. Tidak menambah cache, indeks atau migration.

## Hasil pemeriksaan

- Baseline aktual sebelum perbaikan: 136 tes, 131 lulus, 5 gagal, 2.482 asersi; sama dengan jenis kegagalan Tahap 16.
- Sesudah koreksi lima kegagalan, sebelum hardening tambahan: 138 tes, 2.531 asersi, 0 gagal.
- Akhir suite penuh: 146 tes, 2.648 asersi, 0 gagal/skip/incomplete. SecurityAuditTest: 8 tes, 117 asersi; pengujian gabungan Security/Profile juga lulus.
- Node: 3 tes konfirmasi modal, 0 gagal/skip. Build Vite dan Pint global lulus setelah perapihan yang disetujui. Syntax PHP diperiksa pada 182 file; AST 45 file format ekuivalen.
- APP_ENV=testing, driver sqlite, database :memory:, DB_URL kosong dan config tidak cached diverifikasi sebelum baseline. Fixture/seeder hanya pada database memory; Storage fake untuk tes berkas. Tidak tersedia database MySQL khusus yang terverifikasi untuk konkurensi.
- Fixture performa valid diperbesar menjadi 123 siswa dan 123 payment: dashboard 22 query sebelum/sesudah; ekspor 7 query, dua chunk default (100+23), 127 baris sheet termasuk empat heading; reader XLSX nyata, jumlah angka cocok dengan ReportData. Pengamatan lokal terakhir ekspor sekitar 144 ms, peak proses PHP 112 MiB pada run gabungan; bukan benchmark produksi atau memori tambahan khusus export.
- Chrome headless atas HTML sintetis dari HTTP test: 62 halaman/state pada 360px dan desktop 1280px, 0 overflow halaman dan 0 error JS pada pemeriksaan ulang. Meliputi portal/auth/PPDB/form/revisi/validasi/admin/SPP/guru/siswa/laporan/error. Screenshot dipakai meninjau halaman perwakilan dan modal void pada 360px; chart/tooltip/fallback juga diperiksa pada Tahap 16 dan kembali dalam fixture dashboard. Browser tidak mengirim mutasi ke database utama.
- Poppler: PPDB satu halaman A4 595,28×841,89 pt; kwitansi A5 landscape 595,28×419,53 pt, contoh biasa satu halaman dan 12 bulan dua halaman. Render halaman akhir memperlihatkan sisa bulan, total, petugas/tanda tangan dan footer tanpa potongan.
- Composer validate/audit dan npm audit: lulus/tidak ada advisory yang dilaporkan. Versi aktual: laravel-dompdf 3.1.2, engine dompdf 3.1.6, Excel 4.0.4, PhpSpreadsheet 5.10.0, symfony/mime 7.4.22. Lockfile/dependency tidak diubah.
- Git diff/check dan staging diperiksa; tidak ada staging/commit/push/deployment.

Perintah utama: php artisan test --compact; node --test tests/js/confirm-dialog.test.mjs; vendor/bin/pint --test; npm run build; composer validate; composer audit; npm audit; php -l; git diff --check. Pengujian individual lima baseline dan file Auth/Registration/Example/Profile dijalankan sebelum regresi penuh.

## Batas verifikasi dan keputusan sebelum penggunaan

1. Belum membuktikan delapan skenario MySQL paralel: bayar tagihan sama/tumpang tindih, generate bersamaan, transfer vs penerimaan, kapasitas vs penerimaan, dua void, void vs bayar ulang, dan alokasi nomor paralel. Audit lock serta tes SQLite bukan bukti jaminan konkurensi MySQL.
2. Void melepas FK payment pada bill sehingga rincian bulan lama tidak direkonstruksi. Tidak membuat histori palsu/audit-trail/schema baru.
3. Terdapat celah waktu setelah pemeriksaan void terakhir pada PDF hingga response dikirim. Tidak menahan lock selama render/pengiriman dan tidak mengklaim celah tersebut mustahil.
4. Fixture 123 bukan stress test operasional. Export masih membangun workbook PhpSpreadsheet di memori; ukur kebutuhan nyata dan query MySQL/EXPLAIN sebelum memutuskan optimasi atau indeks.
5. Validasi infrastruktur, pengiriman email eksternal, backup/restore dan kebijakan penggunaan tetap perlu dilakukan pada lingkungan terisolasi. Tidak ada klaim production-ready.
6. Dokumen handover historis terpisah tidak ditemukan; menggunakan PRD, DDL, design, progress, source, riwayat percakapan dan hasil aktual.

## Daftar file fungsi, pengujian dan dokumentasi

- `README.md`
- `app/Http/Controllers/ProfileController.php`
- `app/Http/Controllers/Siswa/SppController.php`
- `database/factories/UserFactory.php`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/views/admin/spp/payments/show.blade.php`
- `resources/views/errors/403.blade.php`
- `resources/views/errors/404.blade.php`
- `resources/views/errors/419.blade.php`
- `resources/views/errors/500.blade.php`
- `resources/views/guru/classes/show.blade.php`
- `resources/views/profile/partials/delete-user-form.blade.php`
- `resources/views/siswa/spp/index.blade.php`
- `tests/Feature/Auth/AuthenticationTest.php`
- `tests/Feature/Auth/RegistrationTest.php`
- `tests/Feature/ExampleTest.php`
- `tests/Feature/SecurityAuditTest.php`
- `tests/js/confirm-dialog.test.mjs`
- `progress.md`
- `docs/audit-tahap-17.md`

## Daftar file khusus perapihan format yang disetujui

Daftar berikut diproses oleh Pint saja; AST sebelum/sesudah ekuivalen. Perubahan fungsi di luar daftar ini dijelaskan pada temuan dan Git diff.

- `app/Helpers/HijriHelper.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `app/Http/Controllers/PublicPortalController.php`
- `app/Http/Middleware/IndonesianAuthMessages.php`
- `app/Http/Middleware/RoleMiddleware.php`
- `app/Http/Middleware/StudentActiveMiddleware.php`
- `app/Models/AcademicYear.php`
- `app/Models/Announcement.php`
- `app/Models/PpdbRegistration.php`
- `app/Models/PpdbWave.php`
- `app/Models/SppBill.php`
- `app/Models/SppPayment.php`
- `app/Models/User.php`
- `app/Services/NisGenerator.php`
- `app/Services/ReceiptNumberGenerator.php`
- `app/Services/RegistrationNumberGenerator.php`
- `app/Services/Terbilang.php`
- `bootstrap/app.php`
- `database/migrations/0001_01_01_000000_create_users_table.php`
- `database/migrations/2026_10_15_030001_create_school_profiles_table.php`
- `database/migrations/2026_10_15_030002_create_teachers_table.php`
- `database/migrations/2026_10_15_030003_create_academic_years_table.php`
- `database/migrations/2026_10_15_030004_create_classrooms_table.php`
- `database/migrations/2026_10_15_030005_create_ppdb_waves_table.php`
- `database/migrations/2026_10_15_030006_create_ppdb_tracks_table.php`
- `database/migrations/2026_10_15_030007_create_ppdb_quotas_table.php`
- `database/migrations/2026_10_15_030008_create_spp_tariffs_table.php`
- `database/migrations/2026_10_15_030009_create_ppdb_registrations_table.php`
- `database/migrations/2026_10_15_030010_create_ppdb_documents_table.php`
- `database/migrations/2026_10_15_030011_create_students_table.php`
- `database/migrations/2026_10_15_030012_create_spp_payments_table.php`
- `database/migrations/2026_10_15_030013_create_spp_bills_table.php`
- `database/migrations/2026_10_15_030014_create_announcements_table.php`
- `database/migrations/2026_10_15_030015_create_gallery_items_table.php`
- `database/seeders/AcademicDataSeeder.php`
- `database/seeders/AnnouncementSeeder.php`
- `database/seeders/DatabaseSeeder.php`
- `database/seeders/ExampleStudentSeeder.php`
- `database/seeders/SchoolProfileSeeder.php`
- `database/seeders/UserSeeder.php`
- `routes/auth.php`
- `routes/web.php`
- `tests/Feature/MasterDataTest.php`
- `tests/Feature/PpdbApplicantTest.php`
- `tests/Feature/PublicContentManagementTest.php`
