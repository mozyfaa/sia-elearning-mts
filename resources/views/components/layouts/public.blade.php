@php
    $school = \App\Models\SchoolProfile::first() ?? new \App\Models\SchoolProfile([
        'name' => 'MTs SA Raudhotut Tholibin Kembaran',
        'official_name' => 'MTsS SA Raudhotut Tholibin Kembaran',
        'npsn' => '20363426',
        'school_status' => 'Swasta',
        'founded_date' => '2010-10-20',
        'accreditation' => 'B',
        'accreditation_sk' => '137/BAP-SM/X/2014',
        'address' => 'Jl. Pesantren RT 02 RW 07, Desa Dukuhwaluh, Kecamatan Kembaran, Kabupaten Banyumas, Jawa Tengah',
        'email' => 'info@mtssaraudhotuttholibin.sch.id',
        'phone' => '081228491234',
        'service_hours' => 'Senin - Sabtu: 07.00 - 14.30 WIB',
    ]);
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title . ' | ' : '' }}{{ $school->name }}</title>
    <meta name="description" content="{{ $metaDescription ?? 'Portal Resmi ' . $school->name . ' - Sistem Informasi Akademik, PPDB Online & Pembayaran SPP Madrasah.' }}">

    <!-- Open Graph -->
    <meta property="og:title" content="{{ isset($title) ? $title . ' | ' : '' }}{{ $school->name }}">
    <meta property="og:description" content="{{ $metaDescription ?? 'Portal Resmi ' . $school->name . ' - Sistem Informasi Akademik, PPDB Online & Pembayaran SPP Madrasah.' }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">

    <link rel="canonical" href="{{ url()->current() }}">

    <!-- Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface text-ink font-sans antialiased flex flex-col min-h-screen">
    <x-toast />

    <!-- Top Thin Strip: Tanggal Masehi & Hijriah (Desktop) -->
    <div class="hidden md:block bg-primary-dark text-white/80 py-1.5 px-4 text-xs border-b border-white/10">
        <div class="mx-auto w-full max-w-6xl flex items-center justify-between">
            <div class="flex items-center gap-2">
                <x-icon name="calendar" class="size-3.5 text-accent" />
                <x-hijri-date />
            </div>
            <div class="flex items-center gap-4 text-white/70">
                <span class="flex items-center gap-1">
                    <x-icon name="clock" class="size-3.5" />
                    {{ $school->service_hours }}
                </span>
                <span class="flex items-center gap-1">
                    <x-icon name="phone" class="size-3.5" />
                    {{ $school->phone }}
                </span>
            </div>
        </div>
    </div>

    <!-- Sticky Navbar -->
    <header class="sticky top-0 z-40 bg-primary text-white shadow-md" x-data="{ mobileMenu: false }">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between">
                <!-- Brand Logo & Name -->
                <a href="{{ route('home') }}" class="flex items-center gap-3 min-w-0">
                    <x-school-logo class="size-10 bg-white/10 p-1" :school="$school" />
                    <div class="truncate">
                        <span class="block text-base sm:text-lg font-extrabold tracking-tight text-white leading-tight truncate">
                            {{ $school->name }}
                        </span>
                        <span class="block text-[11px] text-white/75 font-medium tracking-wide">
                            Madrasah Tsanawiyah Unggul
                        </span>
                    </div>
                </a>

                <!-- Desktop Nav -->
                <nav class="hidden lg:flex items-center gap-1">
                    <a href="{{ route('home') }}" class="px-3 py-2 text-sm font-semibold transition text-white/90 hover:text-white {{ request()->routeIs('home') ? 'border-b-2 border-accent text-white' : '' }}">
                        Beranda
                    </a>
                    <a href="{{ route('profile.school') }}" class="px-3 py-2 text-sm font-semibold transition text-white/90 hover:text-white {{ request()->routeIs('profile.school') ? 'border-b-2 border-accent text-white' : '' }}">
                        Profil
                    </a>
                    <a href="{{ route('news.index') }}" class="px-3 py-2 text-sm font-semibold transition text-white/90 hover:text-white {{ request()->routeIs('news.*') ? 'border-b-2 border-accent text-white' : '' }}">
                        Berita & Pengumuman
                    </a>
                    <a href="{{ route('ppdb.info') }}" class="px-3 py-2 text-sm font-semibold transition text-white/90 hover:text-white {{ request()->routeIs('ppdb.info') ? 'border-b-2 border-accent text-white' : '' }}">
                        PPDB
                    </a>
                </nav>

                <!-- Actions / Auth -->
                <div class="hidden lg:flex items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn inline-flex items-center gap-1.5 border border-white/30 text-white hover:bg-white/10 py-2 text-xs font-semibold">
                            <x-icon name="user" class="size-4" />
                            <span>Dashboard ({{ auth()->user()->name }})</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn inline-flex items-center gap-1 border border-white/30 text-white hover:bg-white/10 py-2 text-xs font-semibold">
                            <span>Masuk</span>
                        </a>
                        <a href="{{ route('ppdb.register') }}" class="btn-accent py-2 text-xs shadow-xs">
                            <span>Daftar PPDB</span>
                        </a>
                    @endauth
                </div>

                <!-- Mobile Hamburger Button -->
                <div class="flex items-center gap-2 lg:hidden">
                    <button
                        type="button"
                        @click="mobileMenu = !mobileMenu"
                        class="p-2 text-white hover:bg-primary-dark rounded-lg focus:outline-none"
                        aria-label="Buka menu navigasi"
                    >
                        <x-icon x-show="!mobileMenu" name="bars-3" class="size-6" />
                        <x-icon x-show="mobileMenu" name="x-mark" class="size-6" style="display: none;" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div
            x-show="mobileMenu"
            x-transition
            class="lg:hidden border-t border-white/15 bg-primary-dark px-4 py-4 space-y-2"
            style="display: none;"
        >
            <div class="py-2 text-xs text-white/70 border-b border-white/10 mb-2">
                <x-hijri-date />
            </div>

            <a href="{{ route('home') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold text-white hover:bg-primary {{ request()->routeIs('home') ? 'bg-primary' : '' }}">
                Beranda
            </a>
            <a href="{{ route('profile.school') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold text-white hover:bg-primary {{ request()->routeIs('profile.school') ? 'bg-primary' : '' }}">
                Profil Madrasah
            </a>
            <a href="{{ route('news.index') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold text-white hover:bg-primary {{ request()->routeIs('news.*') ? 'bg-primary' : '' }}">
                Berita & Pengumuman
            </a>
            <a href="{{ route('ppdb.info') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold text-white hover:bg-primary {{ request()->routeIs('ppdb.info') ? 'bg-primary' : '' }}">
                Info & Kuota PPDB
            </a>

            <div class="pt-3 border-t border-white/10 flex flex-col gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn bg-white text-primary hover:bg-white/90 w-full text-center py-2.5 font-bold">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('ppdb.register') }}" class="btn-accent w-full text-center py-2.5 text-base font-bold shadow-md">
                        Daftar PPDB Baru
                    </a>
                    <a href="{{ route('login') }}" class="btn border border-white/40 text-white hover:bg-white/10 w-full text-center py-2 text-sm font-semibold">
                        Masuk ke Akun
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="bg-primary text-white border-t border-primary-dark">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 py-12 md:py-16">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Col 1: Identitas -->
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <x-school-logo class="size-10 bg-white/10 p-1" :school="$school" />
                        <div>
                            <h3 class="text-lg font-bold text-white">{{ $school->name }}</h3>
                            <span class="text-xs text-white/80">Akreditasi: {{ $school->accreditation }}</span>
                        </div>
                    </div>
                    <p class="text-sm text-white/80 leading-relaxed mb-4">
                        {{ $school->address }}
                    </p>
                    <p class="text-xs text-white/60">
                        Mendidik santri berilmu amaliyah, beramal ilmiah, dan berakhlakul karimah.
                    </p>
                </div>

                <!-- Col 2: Kontak & Jam Layanan -->
                <div>
                    <h4 class="text-base font-bold text-white mb-4 flex items-center gap-2">
                        <x-icon name="phone" class="size-4 text-accent" />
                        <span>Kontak & Layanan</span>
                    </h4>
                    <ul class="space-y-2.5 text-sm text-white/85">
                        <li class="flex items-start gap-2">
                            <x-icon name="envelope" class="size-4 text-white/60 shrink-0 mt-0.5" />
                            <span>{{ $school->email }}</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <x-icon name="phone" class="size-4 text-white/60 shrink-0 mt-0.5" />
                            <span>{{ $school->phone }}</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <x-icon name="clock" class="size-4 text-white/60 shrink-0 mt-0.5" />
                            <span>{{ $school->service_hours }}</span>
                        </li>
                    </ul>
                </div>

                <!-- Col 3: Tautan Cepat & Media Sosial -->
                <div>
                    <h4 class="text-base font-bold text-white mb-4">Tautan Cepat</h4>
                    <ul class="space-y-2 text-sm text-white/85 mb-6">
                        <li><a href="{{ route('home') }}" class="hover:text-accent transition">Beranda Utama</a></li>
                        <li><a href="{{ route('profile.school') }}" class="hover:text-accent transition">Profil & Visi Misi</a></li>
                        <li><a href="{{ route('news.index') }}" class="hover:text-accent transition">Berita & Informasi Madrasah</a></li>
                        <li><a href="{{ route('ppdb.info') }}" class="hover:text-accent transition">Informasi PPDB Online</a></li>
                        <li><a href="{{ route('ppdb.register') }}" class="hover:text-accent transition font-semibold text-accent">Formulir Pendaftaran Siswa Baru</a></li>
                    </ul>

                    @if(!empty($school->social_links))
                        <div class="flex items-center gap-3">
                            @foreach($school->social_links as $platform => $link)
                                <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="flex size-8 items-center justify-center rounded-lg bg-white/10 hover:bg-accent text-white transition text-xs font-bold uppercase" title="{{ ucfirst($platform) }}">
                                    {{ substr($platform, 0, 2) }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Copyright -->
            <div class="mt-12 pt-6 border-t border-white/20 text-center text-xs text-white/70 flex flex-col sm:flex-row items-center justify-between gap-2">
                <p>&copy; {{ date('Y') }} {{ $school->name }}. Seluruh hak cipta dilindungi.</p>
                <p>Sistem Informasi Akademik & Portal PPDB</p>
            </div>
        </div>
    </footer>
</body>
</html>
