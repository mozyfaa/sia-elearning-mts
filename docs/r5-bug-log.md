# Catatan bug R5

Tidak ditemukan bug aplikasi baru dalam skenario yang dijalankan. Ini bukan pernyataan bahwa sistem bebas bug: skenario yang belum dijalankan dicatat dalam matriks UAT. Tidak ada perubahan kode aplikasi pada R5.

Keterbatasan operasional yang diketahui: pemicu scheduler permanen belum terverifikasi. Hal tersebut dicatat sebagai batas kesiapan operasional, bukan diklaim sebagai bug baru.

Hambatan alat UAT: setelah satu unggahan pada pendaftaran baru, browser automation tidak menerima event file chooser untuk dokumen berikutnya meski dicoba pada tab baru. Penggantian dokumen pada skenario revisi sebelumnya berhasil menggunakan mekanisme yang sama. Bukti ini belum cukup untuk menyimpulkan ada bug aplikasi; empat unggahan lanjutan ditandai NOT TESTED.

## Investigasi file chooser — BELUM DAPAT DITENTUKAN

Browser in-app: setelah unggahan pertama, event `filechooser` tidak datang untuk input berikutnya, termasuk pada sesi baru. DOM menunjukkan enam input ber-ID unik, tidak disabled, memiliki label dan form. Mekanisme chooser resmi telah dicoba; setInputFiles langsung tidak tersedia pada API browser. Empat jenis dokumen berhasil melalui multipart HTTP terautentikasi, file privat dan metadata diverifikasi, dan pengajuan dilakukan melalui browser. Bukti ini membatasi masalah pada interaksi chooser/alat atau browser, tetapi belum membuktikan penyebab. Native chooser untuk empat dokumen belum diverifikasi; tidak ada perubahan kode aplikasi. Validasi negatif dan KIP belum diuji ulang pada sesi ini.

## Resume final closing

Tidak ditemukan bug aplikasi baru pada pemeriksaan tambahan. Pada pengembangan router demo, path working directory sempat salah dan menghasilkan error lokal; diperbaiki dengan berpindah ke direktori public dan halaman login berhasil dimuat ulang. Ini bukan bug aplikasi produksi. Penyiapan yang sudah digunakan sekarang menolak dengan exit code 1; ketidaktersediaan bukti chooser dan aksesibilitas tetap keterbatasan pengujian.

## Final closure 17 Desember 2026

Tidak ditemukan bug aplikasi baru pada skenario yang dijalankan. MySQL awalnya tidak berjalan dan koneksi ditolak; server MySQL Laragon dinyalakan dengan konfigurasi existing. Event chooser input kedua kembali timeout setelah upload pertama; root cause belum dapat dipastikan. Pada pemeriksaan restore, respons akses langsung 403 semula dibandingkan dengan ekspektasi 404 yang terlalu sempit; pengujian diperbaiki untuk menerima penolakan 403 atau 404, lalu lulus. Ini koreksi ekspektasi pengujian, bukan perbaikan aplikasi.

Lanjutan: chooser input kedua tetap timeout pada tab baru; penyebab aplikasi atau alat belum dapat dibedakan. Modal penerimaan dan menu mobile yang diperiksa mengembalikan fokus setelah Escape. Tidak ditemukan bug aplikasi baru pada skenario yang dijalankan.

Keputusan final: tidak ditemukan bug Critical/High pada skenario yang diuji. Event chooser input kedua tetap timeout; console tidak menunjukkan error dan input memiliki label serta tidak disabled. Penyebab belum ditentukan, sehingga upload browser lengkap tetap belum terbukti. Modal assignment, aktivasi, pembayaran dan void diuji fokus/Escape tanpa hambatan yang diamati; ini bukan audit aksesibilitas menyeluruh. Tidak ada perubahan kode aplikasi.
