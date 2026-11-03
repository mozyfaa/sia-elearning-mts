# Progress Proyek SIA & E-Learning MTs

- Tahap 1/18: skema dan migrasi 16 tabel sesuai DDL selesai.
- Tahap 2/18: model, relasi, enum, dan generator nomor selesai.
- Tahap 3/18: seeder idempoten selesai; file kunci `database/seeders/DatabaseSeeder.php` dan lima seeder kelompok.
- Akun `superadmin@mts.com`, `admin@mts.com`, `guru@mts.com`, `siswa@mts.com`: password awal `[DIHAPUS]` (PRD tidak menyebut password); seeder mereset empat password ini.
- Data contoh tambahan `siswa2@mts.com` dan `siswa3@mts.com` memakai password awal `[DIHAPUS]`.
- Tahun 2026/2027, 3 kelas, 3 gelombang, 3 jalur, 9 kuota, 9 tarif, 3 siswa, 36 tagihan, dan 3 pembayaran contoh.
- NIS dan kwitansi dibuat lewat generator dalam transaksi; nomor disimpan sebelum nomor berikutnya.
- Dua kali `db:seed` menghasilkan jumlah baris identik pada setiap tabel; kredensial, identitas, tarif, tagihan, dan pembayaran diverifikasi.
- DDL tidak memiliki unique untuk nama gelombang per tahun; seeder menggunakan pasangan tahun ajaran dan nama sebagai kunci logis.
- Integrasi lanjutan: controller pembayaran, view, dan ekspor masih membandingkan status/gender dengan string; sesuaikan dengan enum pada tahap terkait.
