# Progress Proyek SIA & E-Learning MTs

- Tahap 1–3/18 selesai: skema 16 tabel, model/enum/generator, dan seeder idempoten; keputusan kredensial mengikuti Tahap 3.
- Tahap 4–5/18 selesai: autentikasi, role, design system, 13 komponen dan layout utama.
- Tahap 6–7/18 selesai: portal dinamis, profil singleton, berita/pengumuman dan galeri; validasi/upload aman dan publikasi terjaga.
- Tahap 8/18 selesai: delapan master (tahun ajaran, kelas, gelombang, jalur, kuota, tarif, akun, guru).
- File kunci: delapan controller Admin, `app/Http/Requests/MasterData`, `app/Services/MasterDataGuard.php`, view master dan `tests/Feature/MasterDataTest.php`.
- Mutasi master diserialisasi dalam transaksi melalui baris migrasi yang tetap; dependensi FK diperiksa sebelum hapus, tanpa perubahan skema.
- Aktivasi tahun konsisten; kuota tidak boleh di bawah accepted; tarif tidak mengubah tagihan historis; kuota kosong dibedakan dari nol.
- Proteksi akun sendiri/Superadmin terakhir dan perubahan role berelasi; profil guru memakai akun guru yang ada, tanpa penghapusan akun otomatis.
- Parameter resource gelombang dibuat eksplisit untuk memperbaiki singularisasi bawaan `ppdb_wafe`.
- Verifikasi: 17 tes/366 asersi lulus pada SQLite in-memory; mencakup master, autentikasi nonaktif, portal, dan regresi konten Tahap 7.
- Build berhasil; formulir kelas/akun/guru diperiksa pada 360px dan desktop; pengujian konkurensi MySQL langsung belum dilakukan.
- Git branch master; perubahan terbatas Tahap 8; tanpa commit/push/deployment. Database utama tidak direset atau di-seed.
- Handover masih tidak tersedia; integrasi berikutnya tetap mencakup perbandingan status/gender berbasis enum pada modul pembayaran/view/ekspor lain.
