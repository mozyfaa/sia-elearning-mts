# Audit akhir R5 — SIA MTsS SA Raudhotut Tholibin Kembaran

## Ruang lingkup dan lingkungan

Audit berbasis risiko terhadap autentikasi, dashboard, PPDB, tes seleksi R1–R4, penerimaan, siswa, SPP, PDF/Excel, database dan scheduler. Mutasi R5 hanya pada MySQL testing `sia_r2_idempotency_test_20261205`, dokumen dan sesi sintetis di direktori sementara. Database utama `sia_elearning_mts` tidak dimutasi dan tidak ada migration utama. Hasil terperinci dan batas ada di [matriks UAT](r5-uat-matrix.md), [bug log](r5-bug-log.md) dan [bukti R4](r4-final-verification.md).

## Hasil

- PHP 183 tes/3.244 asersi pada SQLite memori, Node 31/31, Vite dan Pint lulus; `git diff --check` lulus. Config cache tidak tersedia, `APP_ENV=testing`, `DB_URL` kosong dan foreign key SQLite diaktifkan pada perintah tes.
- Browser R5: Guru login/kelas dan larangan hasil; siswa mengerjakan assignment, autosave, refresh, submit, ownership dan larangan hasil; Superadmin melihat hasil; Admin mencatat pembayaran; Superadmin void, membayar ulang dan mengunduh PDF. Keterhubungan penerimaan dengan 12 tagihan diverifikasi pada fixture R4 melalui query di MySQL uji. Browser R5 juga membuktikan siklus revisi, assignment, submit dan penerimaan pada satu fixture, serta pendaftaran baru dan unggahan pertama. Empat unggahan sisanya tertunda karena event pemilih berkas tidak kembali; alur requirement sampai penerimaan belum diulang pada browser R5.
- HTTP terautentikasi tanpa CSRF dan dengan token tidak valid menghasilkan 419. Feature tests mencakup role, escaping, ownership, mass assignment, replay dan rollback; tidak semua variasi IDOR/XSS telah diuji secara terpisah di browser.
- Sembilan urutan konkurensi R4 dan `performance_schema.data_lock_waits` dapat diperiksa pada artefak R4. Tidak ada perubahan service terkait sejak commit R4; dua pembayaran bersamaan belum diuji pada R5.
- Query `information_schema` pada MySQL uji menemukan FK di assignment, attempt, answer, student dan SPP bill; dua fixture accepted memiliki masing-masing satu student dan 12 bills. Tidak dilakukan audit menyeluruh semua indeks atau data utama.
- Pemeriksaan 360/390/768/1280 px pada login, hasil, requirement, tagihan dan detail PPDB tidak menemukan document-level overflow. Semua kombinasi keyboard/modal dan audit aksesibilitas menyeluruh belum dilakukan.
- Audit kode ringan menunjukkan eager loading dan pagination pada daftar PPDB, hasil dan tagihan; filter/master serta versi terbit masih diambil dengan `get()`. Tidak ada pengukuran beban atau EXPLAIN, sehingga performa skala produksi belum terbukti.

## Operasional dan batas

`schedule:list` menunjukkan `ppdb:expire-exams` setiap menit, tetapi pemeriksaan proses dan tugas Windows tidak menemukan pemicu permanen. Scheduler fallback ketika attempt diakses tidak menggantikan jaminan timeout tanpa request. Backup/pemulihan, konfigurasi produksi dan uji beban belum diverifikasi. Build aset lulus. Jangan menyamakan demo dengan kesiapan produksi.

## Temuan dan kesiapan

Tidak ada bug aplikasi baru yang teridentifikasi dalam skenario yang benar-benar dijalankan. **R5 SEBAGIAN:** beberapa UAT browser kritis dan persiapan fixture demo berulang belum selesai. **KODE: BELUM SIAP dinyatakan siap secara menyeluruh**, karena audit kritis belum lengkap; **DEMO: BELUM SIAP** sampai fixture dan rangkaian demo lengkap dapat diulang; **OPERASIONAL: BELUM SIAP** sampai scheduler, backup/pemulihan dan konfigurasi operasional diverifikasi. Ini adalah status pembuktian, bukan klaim adanya bug kritis yang telah terbukti.

Bukti sintetis tersedia di `output/r5/`; tidak ada kredensial, cookie atau data nyata yang sengaja dicatat. Gunakan [runbook demo](r5-demo-runbook.md) sebagai panduan persiapan, dengan memperhatikan bagian yang belum diverifikasi.

## Lanjutan final hardening

Pada database sintetis, empat unggahan lanjutan berhasil melalui HTTP multipart dan lima file privat diverifikasi; pengiriman untuk verifikasi berhasil melalui browser. File chooser untuk empat dokumen masih belum terbukti dan penyebab belum ditentukan. Browser berhasil membuat paket, draft dan soal, menampilkan preview, menerbitkan versi dan menolak edit dengan 403. Requirement baru tersimpan nonaktif, diaktifkan eksplisit dan aturan umum bertabrakan ditolak; alur tanggal prospektif hingga penerimaan pada sesi ini belum diuji ulang. HTTP terautentikasi tanpa/invalid CSRF mendapat 419 pada upload, requirement dan pembayaran; Admin dengan token valid mendapat 403 untuk mutasi requirement.

Tiga skenario dua proses MySQL pembayaran (identik, overlap, urutan ID terbalik) memperlihatkan lock wait nyata, satu pembayaran berhasil dan lawan serta replay ditolak. [Bukti](../output/r5/payment-concurrency/results.json). Dump database sintetis dipulihkan ke database terisolasi baru; delapan jumlah tabel cocok, 47 FK ada dan model Laravel membaca hasil. [Bukti](../output/r5/backup-restore/results.json). Dump disimpan di temp, bukan di repository. Fixture demo aman yang mencakup seluruh skenario dan dapat diulang masih belum tersedia. Status R5, kode dan demo tetap SEBAGIAN/BELUM SIAP; operasional BELUM SIAP karena scheduler permanen belum terverifikasi.

Verifikasi akhir pembayaran menghitung tepat tiga pembayaran aktif untuk tiga pemenang skenario dengan total Rp625.000; hasil `final-count.json`. Pemeriksaan lima file menemukan semuanya pada disk privat dan status pendaftaran menunggu verifikasi (`output/r5/upload-ppdb/metadata.json`). Backup/restore hanya mencakup database sintetis; pemulihan berkas privat, backup produksi, dan kesinambungan operasional belum dibuktikan. Regresi terbaru PHP 183/3.244, Node 31, Vite, Pint dan diff check lulus.

## Resume R5 final closing

Fixture [prepare.php](../scripts/r5-demo/prepare.php) membuat database MySQL baru bernama acak dengan guard environment, konfigurasi efektif, database, config cache, storage privat sementara dan token kepemilikan. Tidak ada reset otomatis. Fixture mencakup 9 pengguna sintetis, 6 registrasi, 25 dokumen, paket terbit, 2 assignment, 1 attempt final, requirement aktif/nonaktif, 1 siswa, 12 tagihan dan 1 pembayaran. Percobaan pertama dan kedua cocok: [hasil](../output/r5/demo-fixture/final-first.json), [pengulangan](../output/r5/demo-fixture/final-second.json). Setelah attempt demo dipakai, verifikasi menolak dengan exit 1. Database utama tidak dimutasi. Browser memeriksa superadmin, admin, hasil nilai 100, daftar tagihan, serta siswa memulai, autosave dan submit; router demo baru berhasil memuat login dan daftar data.

Storage sintetis disalin ke backup dan dipulihkan terisolasi: 25/25 SHA-256 cocok ([hasil](../output/r5/demo-fixture/storage-restore.json)). Akses Laravel dan otorisasi pada direktori hasil restore belum diuji, sehingga belum membuktikan prosedur restore lengkap. Regresi aktual: PHP 183/3.244 dengan SQLite in-memory, Node 31, build Vite dan Pint lulus. Requirement server-side waktu terkendali tercakup feature tests; rangkaian prospektif khusus browser belum diulang. Status UAT tetap 26 PASS dan 4 NOT TESTED sesuai metode pada matriks.

**R5: SEBAGIAN. KODE: BELUM SIAP dinyatakan siap secara menyeluruh**, karena UAT kritis dan pembuktian metode tertentu belum lengkap. **DEMO: BELUM SIAP dinyatakan lengkap**, karena smoke belum membuktikan seluruh langkah yang disyaratkan termasuk penerimaan manual dan kwitansi pada fixture baru. **OPERASIONAL: BELUM SIAP** karena scheduler permanen dan restore lengkap belum terverifikasi. Tidak ditemukan bug Critical/High baru pada pengujian yang dijalankan; status ini adalah batas bukti, bukan klaim bug baru.

## Final closure 17 Desember 2026

Pada database demo baru, browser membuktikan penolakan penerimaan sebelum tes wajib final, penyimpanan jawaban dan refresh, submit, nilai 100, penerimaan manual, NIS 20260002, 12 tagihan, pembayaran Rp125.000 dan [kwitansi PDF](../output/r5/final-closure/kwitansi.pdf) bulan Juli 2026. [Query database](../output/r5/final-closure/database-check.json) memeriksa 12 periode unik, satu attempt dan satu pembayaran. Penyiapan awal dan pengulangan lulus; setelah digunakan exit 1 sesuai kontrak, kemudian database baru disiapkan dua kali tanpa duplikasi. Semua database lama dipertahankan.

Salinan storage sintetis 25/25 cocok checksum; endpoint Laravel dengan storage restore dan database demo yang sama memberikan pemilik 200, siswa lain 403, guest 302, Admin 200, ID tidak sah 404 dan akses langsung 403. Traversal dan restore database serta storage bersama belum dibuktikan; bukan uji pemulihan produksi. Satu upload browser berhasil, input kedua kembali timeout pada event chooser; empat upload browser dan native chooser belum terbukti. Tab/Shift+Tab diperiksa pada form upload, belum mencakup seluruh modal/viewport kritis. N02 browser untuk pendaftar setelah efektif lulus sampai penerimaan, sementara cakupan histori dan scope lain via browser belum diulang. UAT tetap 26 PASS/4 NOT TESTED. Tidak ada bug Critical/High baru yang ditemukan pada pengujian ini.

Regresi sesi ini: PHP 183 tes/3.244 asersi SQLite memori, Node 31, build Vite, Pint dan diff check lulus. **R5 SEBAGIAN** karena kriteria upload browser dan aksesibilitas kritis masih belum memiliki bukti memadai. **KODE BELUM SIAP** dinyatakan siap menyeluruh; **DEMO SIAP untuk alur PPDB–tes–penerimaan–SPP yang diuji**, dengan keterbatasan upload dan aksesibilitas; **OPERASIONAL BELUM SIAP** karena scheduler permanen dan restore produksi belum terverifikasi.

## Lanjutan penutupan

Browser membuktikan pendaftaran sintetis pada jalur berbeda diterima tanpa assignment meski requirement jalur lain aktif ([hasil](../output/r5/final-closure/scope-result.json)). Pada database demo lain yang kepemilikannya diperiksa, tanggal created_at pendaftar sintetis disetel ke sehari sebelum effective_from sebagai fixture historis; browser menerima tanpa attempt dan menghasilkan 12 tagihan ([hasil](../output/r5/final-closure/historical-result.json)). Keputusan accepted yang sudah ada tetap accepted; histori rejected tidak diulang. Bersama bukti setelah efektif, N02 PASS. Browser chooser input kedua tetap timeout pada tab baru, maka N01 tetap NOT TESTED. Keyboard/modal dan viewport diuji sebagian ([cakupan](../output/r5/final-closure/accessibility-followup.json)); N05 tetap NOT TESTED. N06 tetap NOT TESTED dari pemeriksaan sebelumnya. UAT terbaru 27 PASS/3 NOT TESTED.

Tidak ada perubahan kode aplikasi dan pengujian regresi penuh sesi sebelumnya tetap berlaku sebagai bukti historis, tidak dijalankan ulang pada lanjutan ini. **R5 SEBAGIAN**, karena upload browser dan aksesibilitas kritis belum tuntas. Kesiapan kode tetap belum dinyatakan menyeluruh; demo alur utama siap dengan batas, operasional belum siap.

## Keputusan akhir R5

**R5 SELESAI DENGAN CATATAN. KODE SIAP; DEMO SIAP; OPERASIONAL BELUM SIAP.** Penilaian berlaku untuk cakupan R5 dan bukan pernyataan siap produksi. Bukti integrasi PPDB–tes–penerimaan–SPP, konkurensi MySQL, fixture terisolasi, backend upload dan otorisasi storage sintetis tersedia di matriks dan artefak terkait. Tidak ada bug Critical/High yang diketahui pada pengujian yang dijalankan.

Regresi final sesi ini: PHP 183 tes/3.244 asersi dengan SQLite in-memory dan FK aktif, Node 31 tes, Vite, Pint dan diff check lulus. Tidak ada perubahan kode aplikasi. Feature test `test_nonwaiting_states_and_final_metadata_block_both_decisions` memeriksa status accepted dan rejected tidak ditimpa; test requirement memeriksa prospektif dan skor final tanpa keputusan otomatis. Inspeksi service aktivasi tidak menunjukkan pembuatan assignment otomatis.

N05 memenuhi cakupan risiko yang diuji: modal penerimaan, assignment, aktivasi, pembayaran dan void memiliki pemeriksaan keyboard/fokus; submit ujian sebelumnya terbukti melalui browser, namun keyboard khusus submit belum diuji terpisah. Ini bukan audit WCAG menyeluruh. N01 tetap NOT TESTED untuk empat input browser/native chooser: satu upload browser dan empat HTTP berhasil sebelumnya, tetapi timeout chooser tidak membuktikan penyebab atau keberhasilan browser penuh. Risiko metode ini diterima sebagai catatan nonblocking sesuai kriteria R5. N06 tetap NOT TESTED: scheduler terdaftar, pemicu permanen belum ditemukan. Backup/restore produksi dan pemulihan storage produksi belum diuji; restore storage sintetis memakai database metadata demo yang sama. UAT final 28 PASS/2 NOT TESTED.
