# Progress Proyek SIA & E-Learning MTs

- Tahap 1–3/18 selesai: skema, model/enum/generator, dan seeder idempoten.
- Akun utama: superadmin/admin/guru/siswa `@mts.com`, password `password`; seeder mereset empat password tersebut.
- Tahap 4/18 selesai: login email, role, akun nonaktif, dan dashboard sementara.
- Tahap 5/18 selesai: token Tailwind v4, font Plus Jakarta Sans, 13 komponen, layout publik/dashboard/guest.
- File kunci: `resources/css/app.css`, `resources/js/app.js`, `resources/views/components`, `resources/views/layouts`, dan dashboard-placeholder.
- Layout komponen memakai include ke layout utama; sidebar mengikuti enum role dan status siswa aktif.
- Badge memakai label enum; modal menangani fokus/konfirmasi; form, empty state, tanggal Hijriah, toast 4 detik dan loading konsisten.
- `@apply` tombol/badge diekspansi agar kompatibel Tailwind v4; pipeline PostCSS tetap digunakan.
- Verifikasi: build berhasil, 13 komponen dirender, 6 pengujian HTTP/107 asersi lulus, login diperiksa pada viewport 360px.
- Integrasi lanjutan: controller pembayaran, view dan ekspor modul lain masih membutuhkan penyesuaian perbandingan status/gender ke enum.
