# Verifikasi akhir R4

Lingkungan mutasi: MySQL `sia_r2_idempotency_test_20261205`, `APP_ENV=testing`, DB URL kosong, dokumen dan sesi browser pada direktori sementara; database utama tidak digunakan untuk data sintetis. Tidak ada migration pada database utama. Fixture requirement yang sudah efektif menggunakan tanggal yang dikendalikan langsung pada database uji, setelah aktivasi prospektif melalui service.

## Urutan lock yang diaudit

| Operasi | Lock utama dalam transaksi |
| --- | --- |
| Penugasan | registrasi, versi; penugasan diperiksa setelah lock registrasi |
| Mulai attempt | registrasi, assignment, attempt |
| Submit, autosave, timeout | attempt; submit/timeout menghitung hasil dari jawaban yang tersimpan saat lock dipegang |
| Aktivasi requirement | tahun ajaran, requirement, versi |
| Penerimaan | anchor migration, registrasi, jalur dan dokumen, tahun ajaran, requirement, assignment, attempt, gelombang, kuota, registrasi accepted, kelas, tarif, NIS dan data siswa/tagihan |

Tahun ajaran menserialisasi aktivasi dan pemeriksaan requirement; registrasi menserialisasi assignment dengan penerimaan; attempt menserialisasi submit dengan pembacaan penerimaan. Transaksi menggunakan ulang pembacaan terkunci dan retry yang disediakan Laravel. Ini bukan bukti untuk semua kemungkinan kombinasi beban.

## Persaingan MySQL

Sembilan urutan dua proses lolos dengan antrean lock teramati melalui `performance_schema.data_lock_waits`: assignment lalu acceptance opsional, kebalikannya, assignment lalu acceptance wajib belum selesai, submit lalu acceptance wajib, kebalikannya, aktivasi masa depan lalu acceptance, kebalikannya, dua acceptance opsional, dan dua acceptance wajib belum selesai. Acceptance berhasil menghasilkan satu siswa dan 12 tagihan; acceptance yang ditolak menghasilkan nol siswa dan tagihan. Assignment tidak membuat attempt. Skenario sebelumnya dua assignment identik dan dua aktivasi yang tumpang tindih juga lulus. Harness dan hasil mesin disimpan di `%TEMP%/sia-r4-final-1854c9e4/race.php` dan `results.json`; keduanya memeriksa nama database sebelum mutasi.

## Browser dan keamanan

Pada database sintetis, Superadmin menugaskan versi published; siswa memulai, menyimpan jawaban, refresh dan mengirim; halaman siswa tidak menampilkan nilai; hasil Admin/Superadmin sesuai skor 0 dan ringkasan satu jawaban salah; penerimaan sebelum ujian ditolak dan setelah submit diterima dengan satu NIS dan 12 tagihan. Admin menerima pendaftar opsional tanpa assignment/attempt serta menugaskan ulang versi yang sama tanpa duplikasi. Pengaturan requirement Superadmin dan responsif hasil/pengaturan pada 360, 390, 768 dan 1280 px telah diperiksa pada checkpoint sebelumnya; modal penugasan 360 px tidak overflow. Konsol pada alur yang diperiksa tidak menunjukkan error. Pemeriksaan terpisah seluruh kombinasi viewport, role Guru/Guest melalui browser, keyboard semua modal, dan seluruh variasi IDOR belum dilakukan; feature test mencakup larangan akses siswa dan Guru, ownership, kunci, replay, rollback dan data historis. POST tanpa token menerima 419; uji CSRF terautentikasi secara terpisah belum dilakukan.

Regresi akhir: PHP 183 tes/3.244 asersi, Node 31 tes, Vite build, Pint dan git diff --check lulus. Scheduler permanen Laragon untuk `ppdb:expire-exams` masih memerlukan konfigurasi operasional dan belum diverifikasi; tidak ada tugas Windows permanen yang dibuat. R5 belum dimulai.
