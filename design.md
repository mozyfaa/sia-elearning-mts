# Design System — Sistem Informasi Akademik MTs
**Tailwind CSS v4 · Blade + Alpine.js · Light mode only · Mobile-first · Bahasa Indonesia**

> Acuan UI/UX untuk AI Agent. Alur dan data ada di `prd.md`. Perluas `resources/css/app.css` bawaan Breeze; jangan mengganti pipeline `@tailwindcss/postcss`.

## 1. Prinsip
1. **Teduh & berwibawa:** dominan emerald, ruang lapang, tipografi jelas.
2. **Mobile-first:** rancang di 360px dahulu, lalu `sm`/`md`/`lg`. Mayoritas pengguna di smartphone.
3. **Satu aksi utama per layar:** tombol emas (`accent`) hanya untuk CTA utama (mis. "Daftar PPDB").
4. **Konsisten:** gunakan komponen & token di bawah; jangan hardcode hex atau ukuran acak di Blade.
5. **Light mode saja:** jangan tambahkan varian `dark:`.

## 2. Token Warna
Definisikan di `resources/css/app.css` (CSS-first, tanpa `tailwind.config.js`):

```css
@import "tailwindcss";

@theme {
  --font-sans: "Plus Jakarta Sans", "Inter", ui-sans-serif, system-ui, sans-serif;

  --color-primary: #047857;        /* Emerald Green */
  --color-primary-dark: #065f46;   /* hover/active */
  --color-secondary: #ecfdf5;      /* Soft Mint */
  --color-accent: #d97706;         /* Warm Gold */
  --color-accent-dark: #b45309;    /* hover/active */
  --color-surface: #f8fafc;        /* Clean Slate */
  --color-ink: #0f172a;            /* Dark Slate */
  --color-muted: #475569;          /* teks sekunder */
  --color-line: #e2e8f0;           /* border */
  --color-danger: #dc2626;
  --color-danger-soft: #fef2f2;
  --color-warning-soft: #fffbeb;

  --radius-card: 0.875rem;
  --shadow-card: 0 1px 2px rgb(15 23 42 / 0.05), 0 4px 12px rgb(15 23 42 / 0.06);
}

body { @apply bg-surface text-ink font-sans antialiased; }
```
Utilitas yang dihasilkan: `bg-primary`, `text-ink`, `bg-secondary`, `border-line`, `bg-accent`, dst.

| Token | Penggunaan |
|---|---|
| `primary` | Navbar publik, header banner, footer, sidebar aktif, ikon utama, tombol utama dashboard |
| `secondary` | Background section selang-seling, highlight card, latar statistik, hover baris tabel |
| `accent` | Tombol CTA ("Daftar PPDB"), label pengumuman penting, badge prestasi |
| `surface` | Background halaman |
| `ink` | Judul, isi berita, menu navigasi (jangan pakai `#000`) |
| `muted` / `line` | Teks pendukung / border & pemisah |

**Aksesibilitas kontras:** teks putih di atas `accent` hanya ±3,2:1. Pada tombol emas gunakan `font-bold` dengan ukuran minimal `text-base`; hover memakai `accent-dark`. Jangan menaruh teks kecil (`text-sm` ke bawah) putih di atas emas. Teks putih di atas `primary` aman (±5,5:1).

## 3. Tipografi
Muat di `<head>` kedua layout:
```html
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
```
| Elemen | Kelas (mobile → desktop) |
|---|---|
| Hero H1 | `text-3xl font-extrabold md:text-5xl leading-tight` |
| H1 halaman | `text-2xl font-bold md:text-3xl` |
| H2 section | `text-xl font-bold md:text-2xl` |
| H3 / judul card | `text-base font-semibold md:text-lg` |
| Isi | `text-base leading-relaxed` (artikel: `leading-7`) |
| Teks bantu | `text-sm text-muted` |
| Label form | `text-sm font-medium` |

Angka uang: `tabular-nums`, format `Rp 150.000`. Tanggal: `15 Oktober 2026`; header menampilkan pasangan Masehi + Hijriah (mis. `Kamis, 15 Oktober 2026 · 3 Rabiul Akhir 1448 H`).

## 4. Layout Global & Grid
- Kontainer publik: `mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8`.
- Jarak section publik: `py-12 md:py-20`; section selang-seling `bg-surface` dan `bg-secondary`.
- Dashboard: konten `p-4 md:p-6`, lebar maks `max-w-7xl`.
- Radius: card `rounded-[--radius-card]` (atau `rounded-2xl`), kontrol `rounded-lg`.
- Ikon: **inline SVG Heroicons** (outline, `size-5`) via Blade component `<x-icon name="..."/>`; tanpa library ikon tambahan.

## 5. Kelas Komponen (`@layer components`)
Tambahkan di `app.css`:

```css
@layer components {
  .btn { @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:opacity-50 disabled:cursor-not-allowed; }
  .btn-primary { @apply btn bg-primary text-white hover:bg-primary-dark; }
  .btn-accent  { @apply btn bg-accent text-white text-base font-bold hover:bg-accent-dark shadow-sm; }
  .btn-outline { @apply btn border border-primary text-primary hover:bg-secondary; }
  .btn-ghost   { @apply btn text-ink hover:bg-secondary; }
  .btn-danger  { @apply btn bg-danger text-white hover:bg-red-700; }
  .btn-lg { @apply px-6 py-3 text-base; }

  .card { @apply rounded-2xl border border-line bg-white p-4 shadow-card md:p-6; }
  .card-highlight { @apply rounded-2xl bg-secondary p-4 md:p-6 border border-primary/10; }

  .label { @apply mb-1 block text-sm font-medium text-ink; }
  .input { @apply block w-full rounded-lg border border-line bg-white px-3 py-2.5 text-base text-ink placeholder:text-slate-400 focus:border-primary focus:ring-2 focus:ring-primary/30 focus:outline-none; }
  .input-error { @apply border-danger focus:border-danger focus:ring-danger/30; }
  .help { @apply mt-1 text-sm text-muted; }
  .error-text { @apply mt-1 text-sm text-danger; }

  .badge { @apply inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold; }
  .badge-success { @apply badge bg-secondary text-primary-dark; }
  .badge-warning { @apply badge bg-warning-soft text-accent-dark; }
  .badge-danger  { @apply badge bg-danger-soft text-danger; }
  .badge-info    { @apply badge bg-slate-100 text-slate-700; }
  .badge-gold    { @apply badge bg-accent text-white; }

  .table-wrap { @apply overflow-x-auto rounded-2xl border border-line bg-white; }
  .table { @apply w-full min-w-[40rem] text-left text-sm; }
  .table th { @apply bg-secondary px-4 py-3 font-semibold text-primary-dark whitespace-nowrap; }
  .table td { @apply border-t border-line px-4 py-3; }
  .table tbody tr:hover { @apply bg-surface; }
}
```
Catatan v4: gunakan `focus-visible:outline-*` / `focus:ring-*`, jangan memakai direktif lama (`@tailwind base`, `tailwind.config.js`, `@apply` pada kelas yang tidak ada).

## 6. Blade Components (`resources/views/components`)
| Komponen | Fungsi |
|---|---|
| `layouts/public`, `layouts/dashboard` | Dua layout utama (Bagian 7 & 8) |
| `x-icon` | Inline SVG by name |
| `x-page-header` | Judul halaman + breadcrumb + slot aksi |
| `x-stat-card` | Ikon, label, angka besar, tren opsional; latar `secondary` |
| `x-status-badge` | Memetakan status → badge (tabel Bagian 9) |
| `x-form-field` | Label + input + help + error; prop `name`, `label`, `required` |
| `x-file-upload` | Input berkas + nama file terpilih + batas format/ukuran + status |
| `x-data-table` | Pembungkus `.table-wrap` + empty state + paginasi |
| `x-empty-state` | Ikon + teks + CTA |
| `x-toast` | Flash message (Bagian 10) |
| `x-confirm-modal` | Modal konfirmasi Alpine untuk aksi destruktif (void, tolak, hapus) |
| `x-chart-card` | Card + `<canvas>` untuk Chart.js |
| `x-hijri-date` | Tanggal Masehi + Hijriah via `IntlDateFormatter` `id_ID@calendar=islamic-civil` |
| `x-school-logo` | Logo dari `school_profiles` atau ikon bawaan jika kosong |

## 7. Portal Publik
### 7.1 Navbar (sticky, `bg-primary`)
- Tinggi `h-16`, `sticky top-0 z-40`. Kiri: logo + nama madrasah (`text-white font-bold`, potong dengan `truncate` di mobile). Kanan (≥`lg`): menu **Beranda · Profil · Berita · PPDB**, tombol `Masuk` (`btn-outline` putih) dan `Daftar PPDB` (`btn-accent`).
- Mobile: hamburger (Alpine `x-data="{open:false}"`), panel full-width `bg-primary-dark`, item `py-3`, tombol "Daftar PPDB" lebar penuh di bawah.
- Menu aktif: garis bawah `border-b-2 border-accent`. Teks menu `text-white/90 hover:text-white`.
- Strip tipis di atas navbar (desktop): tanggal Masehi+Hijriah (`text-xs`, `bg-primary-dark text-white/80`).

### 7.2 Footer (`bg-primary text-white`)
Grid `md:grid-cols-3`: identitas + alamat; kontak & jam layanan; tautan cepat + sosmed (ikon). Baris bawah: `© {tahun} {nama madrasah}` pada `border-t border-white/20`. Bagian **Kontak** dan **Galeri** berada di beranda/footer (tidak ada menu terpisah).

### 7.3 Beranda (urutan section)
| # | Section | Background | Isi & gaya |
|---|---|---|---|
| 1 | Hero | `bg-primary` + pola halus | H1 putih, subjudul `text-white/90`, CTA `btn-accent btn-lg` "Daftar PPDB" + `btn-outline` putih "Info PPDB"; badge `Pendaftaran Gelombang X Dibuka` (emas) jika aktif |
| 2 | Statistik | `bg-secondary` | Grid `grid-cols-2 lg:grid-cols-4`: Siswa Aktif, Guru, Rombel, Pendaftar PPDB (+ akreditasi sebagai badge). Angka `text-3xl font-extrabold text-primary` |
| 3 | Sambutan | `bg-surface` | "Assalamu'alaikum Warahmatullahi Wabarakatuh", foto + nama kepala madrasah, teks singkat; `md:grid-cols-[1fr_2fr]` |
| 4 | Alur PPDB | `bg-secondary` | 4–5 langkah bernomor (lingkaran `bg-primary text-white`), horizontal di desktop, vertikal di mobile |
| 5 | Berita Terbaru | `bg-surface` | 3 card berita (gambar `aspect-video`, kategori badge, judul, tanggal, kutipan 2 baris); label `badge-gold` "Penting" bila `is_important`; tautan "Lihat semua" |
| 6 | Galeri | `bg-secondary` | Grid foto `grid-cols-2 md:grid-cols-4`, `aspect-square rounded-xl object-cover` |
| 7 | Kontak | `bg-surface` | Card alamat, telepon, email, jam layanan |

### 7.4 Halaman lain
- **Profil:** tab/anchor (Sejarah, Visi & Misi, Struktur Organisasi, Guru). Visi/misi dalam `card-highlight`; guru grid `grid-cols-2 md:grid-cols-4` (foto bulat, nama, mapel).
- **Berita (daftar):** filter kategori (pill), grid `md:grid-cols-2 lg:grid-cols-3`, paginasi. **Detail:** `max-w-3xl`, gambar utama, meta (tanggal, kategori), isi `prose`-like (`leading-7`, ruang antar paragraf), berita terkait.
- **Info PPDB:** header banner emerald; kartu Syarat, Alur, Jadwal Gelombang (tabel/timeline dengan status Aktif/Akan Datang/Selesai), Kuota per jalur; CTA emas sticky di bawah layar pada mobile (`fixed inset-x-0 bottom-0 bg-white p-3 border-t`).
- **Form Pendaftaran PPDB:** satu halaman, section ber-card bertahap: (1) Pilihan Jalur, (2) Data Calon Siswa, (3) Asal Sekolah, (4) Data Orang Tua/Wali, (5) Akun (email, password, konfirmasi). Grid isian `md:grid-cols-2`; tombol kirim `btn-accent btn-lg` lebar penuh di mobile; ringkasan error di atas form.

## 8. Dashboard Internal
### 8.1 Kerangka
- **Sidebar kiri** `bg-primary`: lebar `w-64` (desktop tetap tampil `lg:`; collapsible ke ikon `w-16` opsional), mobile off-canvas dengan overlay `bg-ink/50` (Alpine `x-data="{sidebar:false}"`). Header sidebar: logo + nama singkat. Item: ikon + label, `text-white/80 hover:bg-primary-dark`; aktif `bg-white text-primary font-semibold` (atau `bg-primary-dark border-l-4 border-accent`). Kelompokkan dengan judul kecil `text-xs uppercase text-white/50`.
- **Topbar** sederhana `bg-white border-b border-line h-16`: tombol hamburger (mobile), judul halaman/breadcrumb, tanggal Masehi+Hijriah (≥`md`), dropdown profil (avatar inisial, nama, role badge, Profil, **Keluar**).
- Konten: `bg-surface`, `x-page-header` di atas.

### 8.2 Menu per Role
| Role | Menu |
|---|---|
| superadmin | Dashboard · **PPDB** (Pendaftar) · **Siswa** · **SPP** (Tagihan, Pembayaran) · **Laporan** · **Konten** (Berita, Galeri, Profil Sekolah) · **Master Data** (Tahun Ajaran, Kelas, Gelombang & Jalur, Kuota, Tarif SPP) · **Pengguna** (Akun, Guru) |
| admin | Dashboard · PPDB · Siswa · SPP · Laporan · Berita |
| guru | Dashboard · Kelas Saya (Daftar Siswa & Status SPP) |
| siswa pendaftar | Dashboard · Status PPDB · Berkas |
| siswa aktif | Dashboard · Profil · Tagihan SPP · Riwayat Pembayaran · Status PPDB |

### 8.3 Pola Halaman
- **Daftar (index):** `x-page-header` + tombol aksi kanan; bar filter (`card` ringkas, `grid sm:grid-cols-2 lg:grid-cols-4`); `x-data-table`; paginasi. Mobile: tabel scroll horizontal di dalam `.table-wrap`; untuk daftar yang sering dipakai di HP (tagihan siswa, pendaftar), tampilkan sebagai **card list** di `<md` dan tabel di `md+`.
- **Form:** card per kelompok isian, `md:grid-cols-2`, tombol aksi di footer card (`Simpan` primary, `Batal` ghost).
- **Detail:** header ringkas + `grid lg:grid-cols-3` (kolom kiri 2/3 info, kanan 1/3 status & aksi).

### 8.4 Halaman Kunci
**Dashboard Admin/Superadmin:** baris `x-stat-card` (`grid-cols-2 xl:grid-cols-4`), lalu dua `x-chart-card` (Pendaftar per Gelombang/Jalur — bar; Pemasukan SPP per Bulan — line/bar), lalu daftar "Pendaftar menunggu verifikasi" dan "Pembayaran terbaru". Warna chart: `primary` (utama), `accent` (pembanding), `#10b981` seri tambahan.

**Detail Pendaftar PPDB (Admin):** kiri: biodata (definition list), orang tua, asal sekolah. Kanan: kartu Status (badge + nomor pendaftaran), daftar berkas (nama, badge status, tombol **Lihat**, **Setujui**, **Tolak** dengan input catatan), kartu Keputusan: `btn-outline` "Minta Perbaikan", `btn-danger` "Tolak", `btn-primary btn-lg` "Terima & Jadikan Siswa" (membuka modal pilih kelas + ringkasan sisa kuota). Tombol keputusan disabled sampai semua berkas disetujui.

**Dashboard Pendaftar:** `card-highlight` besar berisi status (badge + penjelasan satu kalimat + langkah berikutnya); stepper 4 langkah (Isi Data → Unggah Berkas → Verifikasi → Hasil); daftar berkas dengan `x-file-upload` per jenis dan progres "3 dari 5 berkas wajib"; tombol "Kirim untuk Verifikasi" (`btn-primary`, disabled sampai lengkap); tombol "Unduh Bukti Pendaftaran". Hasil Diterima = banner emerald dengan teks selamat; Tidak Diterima = banner netral dengan catatan; Perlu Perbaikan = banner `warning-soft` dengan catatan per berkas.

**Form Pembayaran SPP (Admin):** langkah 1 cari siswa (input + hasil dropdown NIS/nama/kelas); langkah 2 daftar tagihan belum lunas (checkbox besar, bulan, nominal, badge Menunggak); panel ringkasan sticky di kanan/bawah (jumlah bulan, **total** `text-2xl font-extrabold text-primary`); metode sebagai radio-card (Tunai / Transfer / QRIS); tanggal bayar; unggah bukti opsional; tombol `btn-primary btn-lg` "Simpan Pembayaran". Setelah sukses: toast + tombol "Cetak Kwitansi".

**Tagihan SPP Siswa (read-only):** ringkasan atas (Total Tunggakan, Pembayaran Terakhir). 12 kartu bulan `grid-cols-2 md:grid-cols-3 lg:grid-cols-4`: nama bulan, nominal, badge status, tombol "Kwitansi" bila lunas. Latar kartu: Lunas `bg-secondary`, Belum Lunas `bg-white`, Menunggak `bg-danger-soft`. Tab/halaman terpisah "Riwayat Pembayaran" berupa tabel (No. Kwitansi, Tanggal, Bulan, Total, Metode, Unduh).

**Guru — Kelas Saya:** pilih kelas → tabel siswa (NIS, nama, status SPP bulan berjalan, jumlah bulan menunggak); detail siswa menampilkan 12 bulan dalam bentuk chip status. Tanpa tombol ubah.

## 9. Pemetaan Status → Badge
| Domain | Status | Label UI | Badge |
|---|---|---|---|
| PPDB | `pending_documents` | Berkas Belum Lengkap | `badge-warning` |
| PPDB | `waiting_verification` | Menunggu Verifikasi | `badge-info` |
| PPDB | `revision` | Perlu Perbaikan | `badge-warning` |
| PPDB | `accepted` | Diterima | `badge-success` |
| PPDB | `rejected` | Tidak Diterima | `badge-danger` |
| Berkas | `pending` / `approved` / `rejected` | Menunggu / Disetujui / Ditolak | info / success / danger |
| SPP | paid | Lunas | `badge-success` |
| SPP | unpaid, belum jatuh tempo | Belum Lunas | `badge-warning` |
| SPP | unpaid, lewat jatuh tempo | Menunggak | `badge-danger` |
| Pembayaran | void | Dibatalkan | `badge-danger` |
| Berita | important | Penting | `badge-gold` |
| Gelombang | aktif / akan datang / selesai | Aktif / Akan Datang / Selesai | success / info / info |

## 10. Umpan Balik & Status UI
- **Toast** (`x-toast`, Alpine): pojok kanan atas (mobile: atas, lebar penuh `mx-4`), hilang otomatis 4 detik, dapat ditutup. Varian: success (border-kiri `primary`), error (`danger`), warning (`accent`). Sumber: `session('success'|'error'|'warning')`.
- Validasi: pesan di bawah field (`error-text`) + ringkasan alert di atas form panjang; field error memakai `.input-error`.
- Tombol submit: nonaktifkan + teks "Menyimpan…" saat dikirim (Alpine `x-data` + `@submit`).
- Aksi destruktif/penting (tolak, void, hapus, terima & jadikan siswa) wajib `x-confirm-modal`.
- Empty state di setiap daftar (ikon, "Belum ada data …", CTA bila relevan).
- Halaman error 403/404/419/500 bertema (logo, pesan Indonesia, tombol kembali).

## 11. Responsif
| Breakpoint | Aturan |
|---|---|
| `<640` (HP, basis 360px) | Satu kolom, navbar hamburger, sidebar off-canvas, tabel → card list/scroll internal, tombol utama lebar penuh, target sentuh ≥ 44px |
| `md` ≥768 | Grid 2 kolom, tabel penuh, tanggal Hijriah di topbar |
| `lg` ≥1024 | Sidebar tetap tampil, navbar horizontal, grid 3–4 kolom |
| `xl` ≥1280 | Dashboard 4 kartu statistik sebaris |
Halaman tidak boleh scroll horizontal; hanya `.table-wrap` yang boleh.

## 12. Alpine.js
Hanya untuk: toggle navbar/sidebar, dropdown profil, modal konfirmasi, toast, tab, pratinjau nama file upload, pencarian siswa (debounce ringan). Tidak ada state global; tidak menambah library JS selain Chart.js (CDN) di halaman yang memerlukannya.

## 13. Dokumen Cetak (PDF dompdf)
Dompdf tidak mendukung utilitas Tailwind modern: gunakan **CSS inline sederhana** di view khusus (`pdf/*.blade.php`), font `DejaVu Sans`, ukuran A4 (kwitansi boleh A5 landscape), warna emerald untuk garis kop dan judul.
- **Kwitansi:** kop (logo kiri, nama + alamat + kontak tengah, garis ganda `#047857`), judul "KWITANSI PEMBAYARAN SPP", tabel identitas (No. Kwitansi, Nama, NIS, Kelas), tabel rincian bulan + nominal, total tebal dengan terbilang opsional, metode & tanggal, blok tanda tangan kanan (Penerima & Bendahara) + area stempel, catatan kaki "Simpan kwitansi ini sebagai bukti pembayaran yang sah."
- **Bukti Pendaftaran:** kop yang sama, nomor pendaftaran besar, tabel biodata ringkas, jalur & gelombang, status, tanggal cetak.

## 14. SEO & Meta (halaman publik)
`<html lang="id">`, `<title>{halaman} | {nama madrasah}</title>`, `meta description` (≤160 karakter), Open Graph (`og:title`, `og:description`, `og:image` dari logo/gambar berita), `link rel="canonical"`, satu `<h1>` per halaman, `alt` pada gambar, gambar `loading="lazy"` (kecuali hero), URL bersih (`/berita/{slug}`). Halaman dashboard: `meta robots noindex`.

## 15. Checklist Kepatuhan Desain
- [x] Semua warna dari token; tidak ada hex di Blade
- [x] Font Plus Jakarta Sans termuat (fallback Inter)
- [x] Navbar publik sticky emerald + hamburger; dashboard sidebar collapsible + topbar
- [x] CTA emas hanya untuk aksi utama dan memenuhi aturan kontras
- [x] Tampil benar di 360px tanpa scroll horizontal halaman
- [x] Semua status memakai `x-status-badge` sesuai Bagian 9
- [x] Toast, konfirmasi modal, empty state, dan state loading konsisten
- [x] Tanggal Masehi + Hijriah muncul di header; label UI 100% bahasa Indonesia
- [x] Kwitansi dan bukti pendaftaran PDF sesuai Bagian 13

## R2 — Antarmuka Tes Seleksi PPDB

Sidebar Admin dan Superadmin menyediakan menu Tes Seleksi PPDB. Daftar paket menampilkan versi terbaru dan jumlah soal; detail paket menyediakan pembuatan draft dan daftar versi. Halaman versi menampilkan pratinjau pilihan dan kunci khusus pengelola, pengaturan durasi, serta publikasi dengan konfirmasi. Form soal menyediakan empat isian A–D dan radio satu kunci; versi terkunci ditampilkan tanpa aksi edit. Tampilan menggunakan komponen dashboard, token emerald, ringkasan validasi, empty state, dan konfirmasi yang tersedia. Pemeriksaan lebar index, form paket, detail paket, versi dan editor pada 360/390/768/1280 tidak menunjukkan overflow halaman; modal 360 px menerima Tab dan Escape. Interaksi lengkap pada seluruh ukuran masih perlu diuji.


## R3 — Pengerjaan Tes Siswa

Menu Tes Seleksi PPDB pada layanan siswa menuju daftar penugasan dan pesan tunggu. Petunjuk menampilkan jumlah soal, durasi, satu kesempatan, risiko koneksi dan konfirmasi mulai. Layar pengerjaan menempatkan nama tes, penghitung waktu, pilihan A–D, status autosave, tombol navigasi dan nomor soal terjawab dalam kartu responsif; modal pengiriman merangkum jawaban tersimpan dan belum dijawab. Halaman selesai menampilkan konfirmasi tanpa nilai maupun kunci. Ketika skema revisi belum tersedia, halaman daftar menampilkan pesan layanan belum tersedia.


## R4 — Checkpoint kartu penugasan

Detail pendaftar menampilkan kartu Tes Seleksi, status penugasan dan pilihan versi terbit dengan konfirmasi. Status dan nilai hanya muncul untuk pengelola; nilai ditampilkan hanya setelah attempt final. Daftar penugasan dan hasil menyediakan filter, ringkasan, paginasi, status dan tautan detail; skor hanya ditampilkan setelah selesai. Pengaturan kewajiban menampilkan cakupan dan status, dengan tindakan Superadmin dan konfirmasi aktivasi. Pemeriksaan responsif awal pada halaman hasil dan pengaturan lulus untuk lebar 360, 390, 768 dan 1280 px; Alur utama penugasan, pengerjaan, hasil dan penerimaan sudah diperiksa pada browser sintetis; modal penugasan 360 px tanpa overflow. Sebagian kombinasi role, viewport dan keyboard masih belum diverifikasi.
