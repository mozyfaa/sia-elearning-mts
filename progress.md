# Progress Proyek SIA & E-Learning MTs

- Tahap 1/18: skema dan migrasi 16 tabel selesai; DDL final diverifikasi di MySQL.
- Tahap 2/18: model, relasi, enum, dan generator nomor selesai sesuai cakupan.
- File kunci: `app/Models`, `app/Enums`, `app/Services/NumberSequence.php`, dan tiga generator nomor.
- Seluruh 29 FK diverifikasi dua arah; enum, status tagihan, dan format nomor diuji.
- Generator wajib dalam transaksi; simpan nomor sebelum meminta nomor berikutnya. Penguncian memakai baris migrasi users hingga transaksi berakhir.
- Integrasi berikutnya: controller pembayaran, view, dan ekspor masih membandingkan status/gender dengan string; sesuaikan dengan enum pada tahap terkait.
