# Matriks UAT R5

Lingkungan: server Laravel lokal `127.0.0.1:18774`, MySQL terisolasi `sia_r2_idempotency_test_20261205`, dokumen dan sesi sintetis dalam direktori sementara. PASS hanya untuk langkah yang benar-benar dieksekusi atau tes yang disebut. Skenario R4 lama tidak dihitung sebagai eksekusi browser R5.

| ID | Modul | Role | Skenario | Hasil | Bukti | Catatan |
|---|---|---|---|---|---|---|
| B01 | Autentikasi | Guru | Login dan buka dashboard | PASS | Browser R5, sesi Guru Sintetis | Akun dan kelas sintetis |
| B02 | Akademik | Guru | Buka Kelas Saya | PASS | Browser R5 | Empty state |
| B03 | Otorisasi | Guru | Buka detail hasil PPDB | PASS | Browser R5, HTTP 403 | URL langsung |
| B04 | Ujian | Siswa | Mulai, jawab, autosave, refresh, submit | PASS | [ujian-sintetis.jpg](../output/r5/ujian-sintetis.jpg) | Satu soal; timer 29:59 ke 29:53 |
| B05 | Kerahasiaan | Siswa | Hasil akhir tanpa skor | PASS | Browser R5, halaman selesai | Tidak memeriksa seluruh jaringan respons |
| B06 | Ownership | Siswa | Buka assignment orang lain | PASS | Browser R5, HTTP 403 | Assignment 16 |
| B07 | Otorisasi | Siswa/Guest | Hasil admin ditolak; akses setelah logout dialihkan | PASS | Browser R5 | 403 dan redirect login |
| B08 | Hasil | Superadmin | Detail skor final dari attempt | PASS | Browser R5, assignment 17 | 1 benar, skor 100 |
| B09 | SPP | Admin | Pilih tagihan, catat pembayaran | PASS | Browser R5, kwitansi sintetis 1 | Rp 125.000 |
| B10 | SPP | Superadmin | Void dan histori transaksi | PASS | [void-sintetis.jpg](../output/r5/void-sintetis.jpg), query database uji | Tagihan kembali belum lunas |
| B11 | SPP | Superadmin | Bayar kembali dan unduh kwitansi | PASS | [kwitansi-sintetis.pdf](../output/r5/kwitansi-sintetis.pdf) | Pembayaran sintetis 2 |
| B12 | Responsif | Superadmin | Login, hasil, requirement, tagihan, detail PPDB pada 360/390/768/1280 | PASS | Pengukuran DOM browser R5 | Lebar halaman tidak overflow; bukan audit semua kontrol |
| B13 | PPDB | Admin/Siswa | Penolakan berkas, revisi, unggah pengganti, kirim ulang, persetujuan | PASS | Browser R5, registrasi sintetis 14 | Empat berkas lain tetap disetujui |
| B14 | Integrasi | Admin/Siswa | Setelah revisi, assignment, submit, hasil nol, penerimaan | PASS | [revisi-hingga-penerimaan.jpg](../output/r5/revisi-hingga-penerimaan.jpg) | Fixture tes opsional; konversi diperiksa melalui tampilan |
| B15 | PPDB | Guest/Siswa | Pendaftaran baru dan unggah berkas pertama | PASS | Browser R5, PPDB-2026-0001 | Akun dan data sintetis pada database uji |
| H01 | CSRF | Admin | Request terautentikasi tanpa token dan dengan token salah | PASS | HTTP stack nyata, 419/419 | Middleware aktif; tidak merekam token |
| F01 | Regresi | Semua | Suite PHP | PASS | `php artisan test --compact`: 183 tes, 3.244 asersi | SQLite memori terisolasi |
| F02 | Frontend | Semua | Node, Vite, Pint | PASS | Node 31/31; build dan Pint lulus |  |
| F03 | PPDB | Admin/Siswa | Pendaftaran, upload, revisi dan keputusan | PASS | `PpdbApplicantTest`, `PpdbDocumentReviewTest`, `PpdbFinalDecisionTest` | Feature test, bukan browser R5 |
| F04 | SPP/PDF/Excel | Berbagai | Pembayaran, void, kwitansi dan ekspor | PASS | Suite PHP penuh | Cakupan menurut test, bukan semua alur UI |
| D01 | Integritas | — | FK tabel inti; siswa dan 12 tagihan pada dua fixture | PASS | `r5-db-audit.php` pada database uji | Bukan audit menyeluruh semua tabel |
| C01 | Konkurensi | — | Sembilan urutan R4 dengan lock wait | PASS | [bukti R4](r4-final-verification.md), `%TEMP%/sia-r4-final-1854c9e4/results.json` | Bukti historis diperiksa; kode terkait tidak berubah sejak R4 |
| H02 | CSRF/role | Admin | Upload, requirement, pembayaran tanpa/invalid token; mutasi requirement dengan token valid | PASS | HTTP nyata: 419/419 untuk tiap endpoint, 403 untuk Admin | Tidak menyimpan token |
| D02 | Backup | — | Dump dan restore database sintetis ke database baru | PASS | [hasil restore](../output/r5/backup-restore/results.json) | Delapan jumlah tabel cocok, 47 FK, model Laravel membaca |
| N01 | PPDB E2E | Siswa/Admin | Empat dokumen tersisa untuk pendaftar baru, kirim dan verifikasi di browser R5 | NOT TESTED | — | Satu unggahan browser dan empat multipart HTTP berhasil; semua dokumen terverifikasi pada disk privat dan pengajuan melalui browser berhasil; native chooser empat dokumen tetap belum terbukti |
| N02 | Tes wajib | Admin/Siswa | Requirement prospektif, cakupan dan penerimaan melalui browser R5 | PASS | [historis](../output/r5/final-closure/historical-result.json), [cakupan](../output/r5/final-closure/scope-result.json), [sesudah efektif](../output/r5/final-closure/database-check.json) | Browser: sebelum efektif diterima tanpa attempt; jalur berbeda diterima tanpa penugasan; sesudah efektif diblokir sampai tes final lalu diterima. Fixture historis menyetel created_at hanya pada database demo terisolasi. Histori rejected tidak diuji ulang pada sesi ini. |
| N03 | Manajemen tes | Superadmin | Buat paket, draft, soal A–D, preview, publish; edit published ditolak | PASS | [versi terbit](../output/r5/paket-ujian/terbit.jpg) | Browser: edit langsung mendapat 403 |
| N04 | SPP | Dua Admin | Pembayaran identik, overlap, urutan terbalik dan replay | PASS | [hasil MySQL](../output/r5/payment-concurrency/results.json) | Dua proses, lock wait teramati; replay ditolak |
| N05 | Aksesibilitas | Semua | Modal dan keyboard kritis berbasis risiko | PASS | [cakupan dan batas](../output/r5/final-closure/accessibility-final.json) | Penerimaan, assignment, aktivasi, pembayaran dan void: fokus/Escape diperiksa; submit ujian telah dijalankan melalui browser tetapi keyboard khusus modal submit belum diuji terpisah. Bukan audit WCAG atau semua kombinasi. |
| N06 | Scheduler | — | Pemicu permanen dan timeout tanpa request pada instalasi Laragon | NOT TESTED | `schedule:list` terdaftar; proses/tugas pemicu tidak ditemukan pada pemeriksaan | Jangan menyimpulkan scheduler berjalan |

Ringkasan: PASS 26, FAIL 0, BLOCKED 0, NOT TESTED 4. Ini adalah jumlah baris matriks, bukan jumlah tes PHPUnit.

## Resume final closing

N01 tetap NOT TESTED untuk empat input browser dan native chooser; empat multipart HTTP dan satu upload browser telah terbukti pada sesi sebelumnya. N02 tetap NOT TESTED untuk rangkaian browser terhubung; feature test waktu terkendali `PpdbFinalDecisionTest::test_required_exam_blocks_acceptance_until_final_and_preserves_conversion` dan `PpdbExamTakingTest::test_requirement_is_prospective_conflict_checked_and_requires_final_score` lulus dalam regresi, tanpa menyamakannya dengan browser E2E. N05 tetap NOT TESTED untuk seluruh kombinasi keyboard/modal/viewport. N06 tetap NOT TESTED untuk pemicu permanen; `schedule:list` menunjukkan jadwal tetapi pemeriksaan proses PHP dan nama scheduled task relevan tidak menemukan pemicu. Ringkasan tidak berubah: 26 PASS, 0 FAIL, 0 BLOCKED, 4 NOT TESTED.

Fixture demo terisolasi dibuat dan diverifikasi ulang: [pertama](../output/r5/demo-fixture/final-first.json), [kedua](../output/r5/demo-fixture/final-second.json). Browser memeriksa dashboard, pendaftar dan penugasan, hasil final, 12 tagihan, serta siswa memulai, menyimpan dan mengirim tes pada database demo yang terpisah. Bukti ini tidak menggantikan metode spesifik baris N01/N02/N05/N06.

## Final closure 17 Desember 2026

N01 tetap NOT TESTED: satu unggahan baru berhasil melalui browser; event chooser input kedua kembali timeout setelah reload. Empat unggahan browser tidak dibuktikan; HTTP multipart sebelumnya tetap bukti terpisah. N02 tetap NOT TESTED untuk seluruh skenario metode baris: browser kini membuktikan aturan aktif berlaku dan menolak penerimaan sebelum tes, kemudian tes final dan penerimaan manual berhasil pada registrasi yang sama; kasus historis sebelum efektif dan scope lain tidak diulang melalui browser. Pengujian server-side waktu terkendali lulus dalam suite. N05 tetap NOT TESTED: Tab dan Shift+Tab pada form upload serta modal mulai, submit, penerimaan dan pembayaran dilihat, tetapi cakupan keyboard/fokus dan viewport kritis belum lengkap. N06 tetap NOT TESTED: jadwal terdaftar, proses dan scheduled task relevan tidak ditemukan; tidak ada task dibuat. Ringkasan tetap 26 PASS, 0 FAIL, 0 BLOCKED, 4 NOT TESTED.

Pada fixture baru, penerimaan manual menghasilkan NIS dan 12 tagihan; pembayaran dan [PDF sintetis](../output/r5/final-closure/kwitansi.pdf) berhasil. [Pemeriksaan database](../output/r5/final-closure/database-check.json) memastikan satu attempt final, 12 periode unik dan satu pembayaran. Fixture bekas pakai ditolak, lalu [fixture baru](../output/r5/final-closure/recreated.json) dan [pengulangan](../output/r5/final-closure/recreated-repeat.json) cocok. [Storage restore](../output/r5/final-closure/storage-authorization.json): pemilik/Admin 200, siswa lain 403, guest 302, ID tidak ada 404, akses langsung 403, checksum isi cocok. Database metadata tetap database demo yang sama, bukan restore database dalam pengujian ini; traversal belum diuji.

## Lanjutan penutupan R5

N02 PASS: browser telah menguji sebelum efektif, sesudah efektif, serta jalur berbeda; histori accepted existing tetap accepted. Histori rejected tidak diuji ulang. N01 tetap NOT TESTED karena chooser input kedua timeout bahkan setelah tab browser baru; bukan bukti native chooser ataupun empat upload tersisa. N05 tetap NOT TESTED: pengujian modal penerimaan Tab, Enter, Escape dan pemulihan fokus, menu mobile dan lebar 360/390/768/1280 menambah bukti tetapi belum meliputi semua interaksi kritis. N06 tetap NOT TESTED berdasarkan pemeriksaan sebelumnya. **Jumlah terbaru: 27 PASS, 0 FAIL, 0 BLOCKED, 3 NOT TESTED.** [Cakupan aksesibilitas](../output/r5/final-closure/accessibility-followup.json).

## Keputusan final R5

N05 PASS untuk cakupan berbasis risiko yang dinyatakan pada baris, bukan seluruh kombinasi atau sertifikasi WCAG. Modal assignment, aktivasi dan pembayaran: Tab ke konfirmasi, Escape dan fokus kembali; void: Shift+Tab ke alasan, Escape dan fokus kembali; penerimaan diuji sebelumnya. Modal submit diuji melalui browser sebelumnya, tetapi keyboard khusus modal submit belum diuji terpisah. N01 tetap NOT TESTED untuk empat input browser/native chooser: [percobaan final](../output/r5/final-closure/upload-final.json); backend dan satu upload browser memiliki bukti terpisah. N06 tetap NOT TESTED untuk pemicu permanen. **Total final: 28 PASS, 0 FAIL, 0 BLOCKED, 2 NOT TESTED.**

