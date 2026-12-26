@php
    $school = \App\Models\SchoolProfile::first() ?? new \App\Models\SchoolProfile(['name' => 'Madrasah']);
    $telHref = is_string($school->phone) ? preg_replace('/[^0-9+]/', '', $school->phone) : '';
    $validEmail = is_string($school->email) && filter_var(trim($school->email), FILTER_VALIDATE_EMAIL) ? trim($school->email) : null;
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
    @stack('styles')
    @if($school->logo)<meta property="og:image" content="{{ asset('storage/'.$school->logo) }}">@endif
</head>
<body class="public-portal bg-surface text-ink font-sans antialiased flex flex-col min-h-screen">
    <x-page-loader />
    <a href="#konten-publik" class="skip-link">Lewati ke konten</a>
    <x-toast />

    <!-- Top Thin Strip: Tanggal Masehi & Hijriah (Desktop) -->
    <div class="hidden md:block bg-primary-dark text-white/80 py-1.5 px-4 text-xs border-b border-white/10">
        <div class="mx-auto w-full max-w-6xl flex items-center justify-between">
            <div class="flex items-center gap-2">
                <x-icon name="calendar" class="size-3.5 text-accent" />
                <x-hijri-date />
            </div>
            <div class="flex items-center gap-4 text-white/80">
                @if($school->service_hours)
                    <span class="flex items-center gap-1.5">
                        <x-icon name="clock" class="size-3.5 text-white/70" />
                        <span>{{ $school->service_hours }}</span>
                    </span>
                @endif
                @if($school->phone)
                    @if($telHref !== '')
                        <a href="tel:{{ $telHref }}" class="flex items-center gap-1.5 text-white/85 transition hover:text-white">
                            <x-icon name="phone" class="size-3.5 text-white/70" />
                            <span class="tabular-nums">{{ $school->phone }}</span>
                        </a>
                    @else
                        <span class="flex items-center gap-1.5">
                            <x-icon name="phone" class="size-3.5 text-white/70" />
                            <span class="tabular-nums">{{ $school->phone }}</span>
                        </span>
                    @endif
                @endif
            </div>
        </div>
    </div>

    <!-- Sticky Navbar -->
    <header class="public-nav sticky top-0 z-40 bg-primary text-white shadow-md" x-data="{ mobileMenu: false }" @keydown.escape.window="mobileMenu = false">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between">
                <!-- Brand Logo & Name -->
                <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3 lg:max-w-xs xl:max-w-sm">
                    <x-school-logo :school="$school" :framed="true" class="size-10" />
                    <div class="min-w-0">
                        <span class="block truncate text-sm font-extrabold leading-tight tracking-tight text-white sm:text-base">
                            {{ $school->name }}
                        </span>
                        <span class="block truncate text-[11px] font-medium tracking-wide text-white/80">
                            {{ $school->npsn ? 'NPSN ' . $school->npsn : 'Madrasah Tsanawiyah' }}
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
                        Berita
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
                            <span>Dasbor ({{ auth()->user()->name }})</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn inline-flex items-center gap-1 border border-white/30 text-white hover:bg-white/10 py-2 text-xs font-semibold">
                            <span>Masuk</span>
                        </a>
                        <a href="{{ route('ppdb.register') }}" class="btn-accent py-2 shadow-xs">
                            <span>Daftar PPDB</span>
                        </a>
                    @endauth
                </div>

                <!-- Mobile Hamburger Button -->
                <div class="flex items-center gap-2 lg:hidden">
                    <button
                        type="button"
                        @click="mobileMenu = !mobileMenu"
                        class="min-h-11 min-w-11 p-2 text-white hover:bg-primary-dark rounded-lg"
                        :aria-expanded="mobileMenu" aria-controls="menu-publik" aria-label="Buka menu navigasi"
                    >
                        <x-icon x-show="!mobileMenu" name="bars-3" class="size-6" />
                        <x-icon x-show="mobileMenu" name="x-mark" class="size-6" style="display: none;" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div
            id="menu-publik" x-show="mobileMenu"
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
                Berita
            </a>
            <a href="{{ route('ppdb.info') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold text-white hover:bg-primary {{ request()->routeIs('ppdb.info') ? 'bg-primary' : '' }}">
                Info & Kuota PPDB
            </a>

            <div class="pt-3 border-t border-white/10 flex flex-col gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn bg-white text-primary hover:bg-white/90 w-full text-center py-2.5 font-bold">
                        Buka Dasbor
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
    <main id="konten-publik" class="min-w-0 flex-1">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="public-footer bg-primary-dark text-white border-t border-primary-dark">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 py-12 md:py-16">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Col 1: Identitas -->
                <div>
                    <div class="mb-4 flex items-center gap-3">
                        <x-school-logo :school="$school" :framed="true" class="size-11" />
                        <div class="min-w-0">
                            <h3 class="text-base font-bold leading-snug text-white sm:text-lg">{{ $school->name }}</h3>
                            @if($school->accreditation || $school->npsn)
                                <p class="mt-0.5 text-xs text-white/80">
                                    @if($school->accreditation)Akreditasi {{ $school->accreditation }}@endif
                                    @if($school->accreditation && $school->npsn) · @endif
                                    @if($school->npsn)NPSN {{ $school->npsn }}@endif
                                </p>
                            @endif
                        </div>
                    </div>
                    <p class="mb-4 text-sm leading-relaxed text-white/85">
                        {{ $school->address ?: 'Alamat madrasah belum tersedia.' }}
                    </p>
                    <p class="text-xs leading-relaxed text-white/70">
                        Portal resmi Sistem Informasi Akademik (SIA) &amp; PPDB Online Madrasah.
                    </p>
                </div>

                <!-- Col 2: Kontak & Jam Layanan -->
                <div>
                    <h4 class="mb-4 flex items-center gap-2 text-base font-bold text-white">
                        <x-icon name="phone" class="size-4 text-accent" />
                        <span>Kontak &amp; Layanan</span>
                    </h4>
                    <ul class="space-y-2.5 text-sm text-white/90">
                        <li class="flex items-start gap-2.5">
                            <x-icon name="envelope" class="mt-0.5 size-4 shrink-0 text-white/70" />
                            @if($validEmail)
                                <a href="mailto:{{ $validEmail }}" class="min-h-0 break-all transition hover:text-white hover:underline">{{ $validEmail }}</a>
                            @else
                                <span>{{ $school->email ?: 'Belum tersedia' }}</span>
                            @endif
                        </li>
                        <li class="flex items-start gap-2.5">
                            <x-icon name="phone" class="mt-0.5 size-4 shrink-0 text-white/70" />
                            @if($telHref !== '')
                                <a href="tel:{{ $telHref }}" class="min-h-0 tabular-nums transition hover:text-white hover:underline">{{ $school->phone }}</a>
                            @else
                                <span>{{ $school->phone ?: 'Belum tersedia' }}</span>
                            @endif
                        </li>
                        <li class="flex items-start gap-2.5">
                            <x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-white/70" />
                            <span>{{ $school->service_hours ?: 'Belum tersedia' }}</span>
                        </li>
                    </ul>
                </div>

                <!-- Col 3: Tautan Cepat & Media Sosial -->
                <div>
                    <h4 class="mb-4 text-base font-bold text-white">Tautan Cepat</h4>
                    <ul class="mb-6 space-y-1 text-sm text-white/90">
                        <li><a href="{{ route('home') }}" class="transition hover:text-white hover:underline">Beranda Utama</a></li>
                        <li><a href="{{ route('profile.school') }}" class="transition hover:text-white hover:underline">Profil &amp; Visi Misi</a></li>
                        <li><a href="{{ route('news.index') }}" class="transition hover:text-white hover:underline">Berita &amp; Informasi Madrasah</a></li>
                        <li><a href="{{ route('ppdb.info') }}" class="transition hover:text-white hover:underline">Informasi PPDB Online</a></li>
                        <li><a href="{{ route('ppdb.register') }}" class="font-semibold text-white underline decoration-accent decoration-2 underline-offset-4 transition hover:text-secondary">Formulir Pendaftaran Siswa Baru</a></li>
                    </ul>

                    @if(!empty($school->social_links))
                        <div class="flex items-center gap-3">
                            @foreach($school->social_links as $platform => $link)
                                <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="flex size-8 items-center justify-center rounded-lg bg-white/10 hover:bg-accent text-white transition text-xs font-bold uppercase" title="{{ ucfirst($platform) }}">
                                    <x-icon name="arrow-right" /> <span class="sr-only">{{ ucfirst($platform) }}</span>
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
    @stack('scripts')
</body>
</html>
