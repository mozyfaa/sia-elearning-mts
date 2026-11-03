# Progress Proyek SIA & E-Learning MTs

- Tahap 1/18: skema dan migrasi 16 tabel sesuai DDL selesai.
- Tahap 2/18: model, relasi, enum, dan generator nomor selesai.
- Tahap 3/18: seeder idempoten; akun utama `superadmin@mts.com`, `admin@mts.com`, `guru@mts.com`, `siswa@mts.com` memakai password `password`.
- Seeder mereset password empat akun utama; data siswa contoh dan tagihan memakai generator dalam transaksi.
- Tahap 4/18: login email, penolakan akun nonaktif, middleware role dan student.active selesai.
- Route `/register` ditiadakan; login mengarah ke dasbor sesuai enum role; dasbor sementara memakai `resources/views/dashboard-placeholder.blade.php`.
- Admin dapat melihat master akademik dan tarif, sedangkan perubahan dibatasi untuk superadmin.
- Teks dan pesan validasi autentikasi/profil menggunakan bahasa Indonesia melalui view dan middleware.
- Verifikasi: 5 pengujian HTTP, 83 asersi, termasuk empat akun, 403 lintas role, akun/siswa nonaktif dan validasi.
- Integrasi lanjutan: controller pembayaran, view, dan ekspor lain masih membandingkan status/gender dengan string; sesuaikan dengan enum pada tahap terkait.
