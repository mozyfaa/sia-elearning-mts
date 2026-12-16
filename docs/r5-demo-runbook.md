# Runbook demonstrasi R5

Gunakan Laragon/MySQL lokal dan database baru yang hanya berisi data sintetis. Jangan gunakan `sia_elearning_mts`, database UAT, URL aplikasi utama, atau data nyata. Pastikan `public/build/manifest.json` tersedia; bila tidak, jalankan `npm run build`. Config cache harus tidak ada. Nama database dan token kepemilikan harus dipertahankan di sesi lokal agar verifikasi dapat diulang; jangan masukkan token atau password ke Git.

Jalankan dari root proyek pada PowerShell yang privat. MySQL harus berjalan pada `127.0.0.1:3306`; kredensial MySQL lokal dibaca dari konfigurasi Laravel. Operator memasukkan password demo minimal 12 karakter tanpa menampilkannya. Variabel lingkungan hanya berlaku pada proses terminal ini.

```powershell
$tag = [guid]::NewGuid().ToString('N').Substring(0,12)
$demoRoot = Join-Path $env:TEMP "sia-r5-demo-$tag"
$env:LARAVEL_STORAGE_PATH = Join-Path $demoRoot 'storage'
New-Item -ItemType Directory -Force -Path (Join-Path $env:LARAVEL_STORAGE_PATH 'app/private'), (Join-Path $env:LARAVEL_STORAGE_PATH 'framework/cache/data'), (Join-Path $env:LARAVEL_STORAGE_PATH 'framework/sessions'), (Join-Path $env:LARAVEL_STORAGE_PATH 'framework/views'), (Join-Path $env:LARAVEL_STORAGE_PATH 'logs') | Out-Null
$env:R5_DEMO_STORAGE = Join-Path $env:LARAVEL_STORAGE_PATH 'app/private'
$env:R5_DEMO_LARAVEL_STORAGE = $env:LARAVEL_STORAGE_PATH
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'mysql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3306'
$env:DB_URL = ''
$env:R5_DEMO_DATABASE = "sia_r5_demo_$tag"
$env:DB_DATABASE = $env:R5_DEMO_DATABASE
$env:R5_DEMO_OWNER = [guid]::NewGuid().ToString('N')
$secure = Read-Host 'Password akun demo minimal 12 karakter' -AsSecureString
$ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
try { $env:R5_DEMO_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr) }
php scripts/r5-demo/prepare.php --create
if ($LASTEXITCODE -ne 0) { throw 'Penyiapan demo gagal; hentikan.' }
php scripts/r5-demo/prepare.php
if ($LASTEXITCODE -ne 0) { throw 'Verifikasi demo gagal; hentikan.' }
```

Perintah pertama membuat database baru, menolak nama yang sudah ada, memverifikasi koneksi efektif dan kepemilikan sebelum migration, lalu menyiapkan fixture. Kedua memverifikasi keadaan awal dan tidak membuat duplikasi. Perhatikan `result`, nama database dan `invariants`; bila ada kegagalan jangan melanjutkan demo. Fixture yang sudah berubah karena digunakan **tidak di-reset**: jalankan seluruh persiapan dengan tag baru; database lama tidak dihapus. Simpan token kepemilikan secara aman jika harus memverifikasi ulang dalam terminal lain. Database dan storage sementara membutuhkan pengelolaan operator.

Untuk server, gunakan terminal yang sama setelah verifikasi berhasil:

```powershell
$env:SESSION_DRIVER = 'file'
$env:CACHE_STORE = 'file'
php -S 127.0.0.1:18777 -t public scripts/r5-demo/router.php
```

Buka `http://127.0.0.1:18777` hanya pada komputer lokal. Router menolak environment, target database, storage temp atau config cache yang tidak sesuai. Output fixture menunjukkan database yang efektif; jangan menganggap URL utama memakai database ini. Hentikan server dengan Ctrl+C. Fixture memakai akun `superadmin@r5-demo.invalid`, `admin@r5-demo.invalid`, `guru@r5-demo.invalid` dan `siswa1` sampai `siswa6` pada domain yang sama, semuanya memakai password yang dimasukkan operator.

## Skenario

1. Superadmin: buka dashboard, paket tes, versi terbit dan requirement. Requirement jalur wajib dibuat dengan waktu testing prospektif; requirement jalur opsional nonaktif. Buat draft baru untuk demonstrasi publikasi dan konflik, jangan mengubah versi terbit.
2. Admin: buka daftar PPDB. Pendaftar 1 belum lengkap, 2 menunggu, 3 revisi, 4 dan 5 dokumen disetujui dan ditugaskan, 6 sudah dikonversi. Data status dan berkas historis disimulasikan eksplisit oleh fixture terisolasi; konversi, penugasan, attempt dan pembayaran memakai service aplikasi.
3. Siswa 4: buka tes, petunjuk, mulai, pilih jawaban, amati timer dan autosave, lalu submit. Admin dapat melihat hasil final siswa 5 dan mengambil keputusan manual. Jangan menganggap nilai sebagai penerimaan otomatis.
4. Admin: buka siswa 6, NIS, 12 tagihan dengan tarif Rp125.000, pembayaran sintetis dan kwitansi; Superadmin dapat mendemonstrasikan void pada pembayaran sintetis. Penerimaan pendaftar lain akan mengubah keadaan awal.

## Batas dan operasional

Jadwal `ppdb:expire-exams` terdaftar setiap menit, tetapi pemicu permanen belum terbukti; jangan membuat atau menggandakan scheduler tanpa otorisasi. Backup/restore MySQL sintetis sebelumnya lulus. Salinan 25 file sintetis ke lokasi restore terisolasi cocok SHA-256. Native file chooser empat upload lanjutan, seluruh kombinasi keyboard/modal dan pemulihan produksi belum terbukti. Demo ini bukan bukti kesiapan produksi; verifikasi backup, konfigurasi runtime dan scheduler operasional secara terpisah.

## Bukti penutupan lanjutan

Pada fixture baru, admin tidak dapat menerima pendaftar 4 sebelum tes wajib final; siswa 4 memulai, menyimpan jawaban, refresh dan submit. Admin melihat nilai 100, menerima manual, dan NIS serta 12 tagihan dibuat; pembayaran satu bulan dan kwitansi PDF berhasil. Fixture yang sudah digunakan ditolak oleh verifikasi, dan persiapan database baru kembali cocok pada dua eksekusi. Otorisasi Laravel diuji menggunakan salinan storage: pemilik/Admin diizinkan, siswa lain dan guest tidak dapat membaca. Pengujian memakai database metadata demo yang sama, bukan restore database terpisah; uji traversal dan pemulihan produksi belum dilakukan. Empat input browser tersisa dan cakupan keyboard/modal masih terbuka. Ketentuan batas pada paragraf sebelumnya dibaca bersama pembaruan ini.

Lanjutan browser juga membuktikan jalur berbeda tidak terkena requirement dan pendaftar sintetis sebelum tanggal efektif dapat diterima tanpa attempt. Tanggal historis disimulasikan hanya pada database demo terpisah dengan pemeriksaan kepemilikan, bukan dengan mengubah jam sistem. Empat input browser dan cakupan keyboard/modal tetap terbuka.

Penutupan: modal assignment, aktivasi, pembayaran dan void telah diperiksa dengan keyboard untuk fokus/Escape; pengujian bukan audit WCAG dan keyboard modal submit tidak diuji terpisah. Empat input upload browser/native chooser tetap belum terbukti. Jadwal permanen serta pemulihan produksi tetap tugas operasional sebelum penggunaan berkelanjutan.
