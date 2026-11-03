# AGENTS.md
Proyek: SIA MTsS SA Raudhotut Tholibin Kembaran (Laravel + Breeze Blade + Tailwind v4, Laragon, MySQL sia_elearning_mts).

## Sumber acuan
- prd.md: arsitektur & alur bisnis. design.md: UI/UX. sia-elearning-mts.txt: DDL final.
- Jika konflik, DDL di sia-elearning-mts.txt menang.
- Baca hanya file yang relevan dengan tahap berjalan.

## Konvensi
- Kode, tabel, kolom, Model, Controller, Service, Route: bahasa Inggris.
- Teks UI, pesan validasi, flash message: bahasa Indonesia.
- Tailwind v4 dan token warna sesuai design.md, tanpa dark mode.

## Aturan kerja
- Kerjakan hanya tahap yang diminta; jangan sentuh file di luar cakupan.
- Jangan menjalankan perintah destruktif (migrate:fresh, hapus file) kecuali diminta eksplisit di prompt.

## Penutup setiap tahap (wajib)
Periksa hasil sendiri, lalu tampilkan:
STATUS: SELESAI | SEBAGIAN | GAGAL
FILE DIBUAT/DIUBAH: daftar path
KRITERIA: tiap kriteria [OK]/[TIDAK] + alasan singkat
ERROR/PERINGATAN: isi, atau 'tidak ada'
YANG BELUM: sisa pekerjaan, atau 'tidak ada'
Jika bukan SELESAI, perbaiki dulu sebelum melapor. Lalu perbarui progress.md (maks 15 baris: tahap selesai, file kunci, keputusan teknis).