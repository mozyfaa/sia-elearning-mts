# SIA MTsS SA Raudhotut Tholibin Kembaran

Aplikasi administrasi madrasah: portal publik, PPDB, siswa/wali kelas, SPP manual, dokumen PDF, laporan XLSX dan dashboard. Dashboard menghitung data terbaru saat halaman dimuat ulang. Modul LMS, payment gateway, WebSocket dan notifikasi eksternal belum termasuk cakupan.

## Lingkungan dan pemasangan lokal

- PHP 8.3+, Composer, Node.js/npm, MySQL atau MariaDB; Laravel 13, Breeze Blade, Tailwind v4, Alpine.
- Aktifkan ekstensi sesuai pemeriksaan Composer, termasuk PDO MySQL, mbstring, fileinfo, XML/DOM, ZIP dan GD. Intl diperlukan untuk tanggal Hijriah utama; aplikasi menyediakan fallback.
- Pasang dependency dengan `composer install` dan `npm ci`. Gunakan lockfile yang tersedia.
- Salin `.env.example` ke `.env` pada lingkungan baru, isi konfigurasi lokal melalui pengelola lingkungan, lalu buat APP_KEY dengan `php artisan key:generate`. Jangan mengganti kunci instalasi yang sudah berisi data.
- Siapkan database kosong khusus instalasi tersebut, periksa koneksi, kemudian jalankan `php artisan migrate`. Data awal/seeder hanya dijalankan dengan sengaja pada lingkungan pengembangan yang terisolasi. Atur kredensial akun melalui prosedur pengelola; jangan menyalin kredensial contoh ke produksi.
- Jalankan `npm run build`. Aset publik dapat dihubungkan dengan `php artisan storage:link`; tautan hanya menuju disk public. Arahkan document root web server ke direktori `public`.
- Konfigurasi email reset password mengikuti lingkungan. Pengujian transport array tidak membuktikan pengiriman email eksternal.

## Role dan akses

| Role | Area |
|---|---|
| Superadmin | Administrasi, master, akun/guru, profil/galeri, laporan dan void |
| Admin | PPDB, siswa, SPP, laporan dan berita |
| Guru | Kelas ampuan, termasuk penugasan historis; data SPP read-only |
| Siswa | PPDB sendiri; profil/SPP sendiri setelah status akademik aktif |

Login menggunakan email. Registrasi Breeze `/register` sengaja tidak tersedia; pendaftaran hanya melalui `/ppdb/daftar`. Status akun dan status akademik siswa berbeda. Superadmin tidak dapat menghapus akunnya sendiri. Penghapusan akun dengan referensi database ditolak tanpa mengakhiri sesi.

## Penyimpanan dan keamanan

Dokumen PPDB dan bukti SPP berada pada `storage/app/private`; akses melalui controller dengan otorisasi, bukan URL publik. Logo, foto dan gambar berita/galeri berada pada disk public. Jangan mengekspos direktori storage, vendor, backup, log atau konfigurasi melalui web server.

PDF dan XLSX diunduh melalui endpoint privat. Ekspor memakai teks eksplisit untuk identifier dan input pengguna. Pemasukan hanya payment sah; void tetap sebagai arsip. Kelas pada laporan berarti kelas saat ini, bukan snapshot historis.

Untuk persiapan penggunaan, verifikasi HTTPS, APP_DEBUG=false, cookie/session yang sesuai, izin minimum filesystem, backup database bersama berkas privat, kapasitas upload PHP/web server, dan akses setiap role. Simpan APP_KEY serta konfigurasi melalui sarana rahasia lingkungan. README ini tidak menjalankan deployment atau menyatakan aplikasi siap produksi.

## Pengujian terisolasi

`phpunit.xml` menetapkan APP_ENV=testing, SQLite `:memory:`, DB_URL kosong, serta cache/session/mail array. Sebelum menjalankan tes, pastikan tidak ada cache konfigurasi atau environment override yang mengarah ke database utama. Jangan menguji mutasi pada database utama.

- `php artisan test --compact`: suite penuh.
- `php artisan test --filter=SecurityAuditTest`: reproduksi dan regresi hardening Tahap 17.
- `npm run build`: kompilasi aset.
- `node --test tests/js/confirm-dialog.test.mjs`: validasi konfirmasi modal.
- `composer validate`, `composer audit`, `npm audit`: pemeriksaan dependency.
- `vendor/bin/pint --test`: pemeriksaan format seluruh repository. Tahap 17 merapikan tepat 45 file temuan baseline dengan persetujuan pengguna; perbandingan AST memastikan tidak ada perubahan semantik.
- `git diff --check`: integritas patch.

Lihat [audit Tahap 17](docs/audit-tahap-17.md) untuk temuan, bukti, hasil dan keterbatasan. SQLite menguji perilaku/rollback, bukan jaminan penguncian MySQL. Pengujian konkurensi harus memakai database MySQL khusus yang terverifikasi terisolasi.

## Pemeriksaan manual sebelum penggunaan

Verifikasi halaman publik, login tiap role, penolakan akses lintas akun, berkas privat, PPDB sampai konversi, tagihan/pembayaran/void, PDF, XLSX, dashboard, halaman error, dan tampilan 360px. Gunakan data sintetis pada lingkungan validasi; jangan membuat transaksi uji di data operasional.

Hubungan bulan pada pembayaran void tidak dapat direkonstruksi setelah FK tagihan dilepas. Pemeriksaan ulang void setelah render PDF masih menyisakan celah waktu sebelum response dikirim. Uji paralel MySQL, uji beban operasional, backup/restore dan konfigurasi infrastruktur tetap diperlukan sebelum keputusan penggunaan produksi.
