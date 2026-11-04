# Progress Proyek SIA & E-Learning MTs

- Tahap 1–3/18 selesai: skema, model/enum/generator, seeder idempoten.
- Akun utama superadmin/admin/guru/siswa `@mts.com`: password `password`; seeder mereset empat password ini.
- Tahap 4–5/18 selesai: autentikasi, middleware role, design system, 13 komponen dan layout utama.
- Tahap 6/18 selesai: Beranda 7 section, Profil, Berita daftar/detail, dan Info PPDB dinamis.
- File kunci: `app/Http/Controllers/PublicPortalController.php`, `resources/views/public`, dan dua partial publik.
- Berita memakai aturan publikasi yang sama: is_published, published_at terisi dan tidak melewati sekarang; penting didahulukan.
- Statistik rombel/pendaftar mengikuti tahun ajaran aktif; siswa aktif memakai enum StudentStatus.
- Sisa kuota dihitung dari pendaftar accepted per tahun ajaran/gelombang/jalur; minimum nol, kuota kosong ditandai belum diatur.
- Identitas, sambutan, alur, syarat dan kontak berasal dari profil; data kosong ditangani tanpa identitas atau struktur organisasi rekaan.
- Verifikasi: 4 pengujian HTTP/76 asersi lulus, build berhasil; 4 halaman diuji pada viewport 360px tanpa luapan horizontal.
- Integrasi lanjutan: controller pembayaran, view dan ekspor modul lain masih membutuhkan perbandingan status/gender berbasis enum.
