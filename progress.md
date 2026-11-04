# Progress Proyek SIA & E-Learning MTs

- Tahap 1–3/18 selesai: skema 16 tabel, model/enum/generator, dan seeder idempoten; keputusan kredensial mengikuti Tahap 3.
- Tahap 4–5/18 selesai: autentikasi, middleware role, design system, 13 komponen dan layout utama.
- Tahap 6/18 selesai: Beranda 7 section, Profil, Berita daftar/detail, dan Info PPDB dinamis.
- Tahap 7/18 selesai: pengelolaan profil singleton, berita/pengumuman, dan galeri sesuai hak akses PRD.
- File kunci: tiga controller Admin, `app/Http/Requests/Content`, `app/Services/PublicContentFiles.php`, view admin konten, dan tes Tahap 7.
- Validasi mengikuti DDL; gambar JPG/JPEG/PNG/WebP maksimal 2 MB, path acak disk public, file lama dibersihkan setelah commit dan jika tidak direferensikan.
- Slug otomatis menangani konflik; perubahan judul mempertahankan permalink dan penulis; tanggal publikasi kosong diisi saat diterbitkan.
- Draft/future tetap tersembunyi; isi artikel dirender sebagai teks ter-escape untuk mencegah XSS, termasuk konten lama berformat HTML.
- Statistik dan sisa kuota Tahap 6 dipertahankan; navigasi konten yang sudah sesuai role digunakan kembali.
- Verifikasi: 11 tes/219 asersi lulus pada SQLite in-memory melalui migrate biasa; tanpa reset atau pengujian pada database utama.
- Build berhasil; tiga formulir diperiksa pada 360px tanpa luapan horizontal, serta tampilan desktop.
- Berkas handover yang dirujuk tidak ditemukan di repository; implementasi mengikuti AGENTS, PRD, desain, DDL dan artefak tahap sebelumnya.
- Integrasi berikutnya: controller pembayaran, view dan ekspor modul lain masih membutuhkan perbandingan status/gender berbasis enum.
