# Remediasi kredensial sebelum publikasi GitHub

## Kondisi

Pembaruan: rotasi dan penulisan ulang clone selesai; backup database dipulihkan terisolasi dan integritas diperiksa. Kandidat identitas historis telah diganti dengan fixture sintetis dalam seluruh riwayat clone; audit akhir memeriksa kedua branch secara terpisah.

Seeder pengguna dan siswa contoh pada riwayat sejak commit `5dd2be1` memuat password yang masih cocok dengan akun di database lokal. Pemeriksaan hanya-baca menemukan enam akun unik terdampak; daftar ID, email dan role disimpan di luar repository pada direktori backup lokal. Jangan masukkan daftar tersebut atau password ke Git. Kedua branch lokal `master` dan `codex/satu` mengandung commit tersebut. Pemeriksaan berbasis pola tidak membuktikan seluruh riwayat bebas data pribadi atau rahasia lain.

## Rotasi akun lokal — memerlukan persetujuan

1. Verifikasi target database dan daftar enam akun, serta catat ID, role dan relasi sebelum perubahan. Buat backup database sesuai prosedur operator, tanpa memasukkannya ke Git.
2. Dalam sesi lokal privat, gunakan password baru yang unik dan kuat untuk setiap akun, melalui input tersembunyi atau mekanisme reset aman. Jangan menaruhnya pada argumen perintah, source, log, atau chat; jangan gunakan password lama.
3. Dalam transaksi, ubah hanya hash password akun yang telah diverifikasi. Pertahankan ID, role, status dan seluruh relasi; jangan menghapus akun atau data. Pastikan password lama tidak lagi cocok dan password baru cocok tanpa mencetak nilainya. Periksa kembali identitas dan relasi setelahnya.
4. Rotasi juga setiap lingkungan lain yang mungkin memakai password yang sama. Rotasi enam akun telah dijalankan setelah backup dan persetujuan; validasi Laravel menolak password lama dan menerima password baru. Satu sesi database lama dibuat kedaluwarsa tanpa menghapus baris.

## Pembersihan riwayat pada clone terisolasi

1. Simpan bundle asli yang telah diverifikasi di luar direktori kerja; bundle dan clone berisi data sensitif dan harus dilindungi. Uji pemulihan bundle ke direktori baru tanpa mengubah sumber. Simpan perubahan working tree terpisah.
2. Pasang dan verifikasi `git-filter-repo` dari sumber tepercaya bila disetujui; alat tersebut telah dipasang. Kerjakan hanya pada clone terisolasi, setelah perubahan remediasi siap dimasukkan ke riwayat publikasi.
3. Inventarisasi semua branch, tag dan refs yang akan dipublikasikan. Batasi hasil ke refs yang disetujui. Terapkan pembersihan yang peka terhadap konteks pada setiap blob yang memuat penggunaan kredensial sebagai nilai, termasuk dokumentasi historis. Nilai lama juga dapat muncul sebagai kata umum atau nama field yang sah: penggantian global buta dapat merusak kode dan tidak boleh dilakukan. Jangan taruh nilai atau berkas aturan pengganti di repository, argumen, atau log.
4. Hash commit yang ditulis ulang akan berubah. Periksa hubungan dan isi commit R1–R5, bandingkan source dan fitur, serta audit seluruh riwayat hasil termasuk branch/tag yang dipilih. Tinjau tiap kecocokan secara kontekstual; audit juga file environment, backup, unggahan dan data pribadi. Uji aplikasi dan suite regresi pada database terisolasi.
5. Riwayat clone telah ditulis ulang dan pemeriksaan kontekstual kredensial lulus. Kandidat nomor identitas historis diganti secara spesifik dengan nilai sintetis; pencarian ulang pada seluruh referensi tidak menemukan nilai asli. Jangan gunakan force push, jangan timpa riwayat pada repository utama, dan jangan publikasikan bundle atau clone asli.

## Kondisi operasional

Seeder demo hanya berjalan pada `local` atau `testing` dan memerlukan `DEMO_SEEDER_PASSWORD` lokal minimal 12 karakter. Seeder tidak memperbarui atribut akun yang telah ada; perubahan variabel tidak merotasi password akun lama. Gunakan database kosong terisolasi untuk data contoh.

## Audit akhir clone

Kandidat identitas pada seeder historis diganti dengan fixture sintetis secara spesifik di kedua riwayat. Audit memeriksa seluruh commit dan blob yang terjangkau, pola rahasia, file privat dan kandidat data identitas; ini tidak menjamin tidak ada data sensitif yang terlewat. Branch `codex/satu` juga mendapat guard seeder dan pembaruan lockfile. Audit npm dan Composer tidak melaporkan advisory pada lockfile yang diperbarui. Publikasi belum dilakukan; gunakan repository PRIVATE setelah pemeriksaan pemilik.
