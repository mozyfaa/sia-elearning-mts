@php
    $user = auth()->user();
    $role = $user->role instanceof \App\Enums\UserRole ? $user->role->value : (string) $user->role;
    $school = \App\Models\SchoolProfile::first() ?? new \App\Models\SchoolProfile(['name' => 'MTs SA Raudhotut Tholibin Kembaran']);
    $isStudentActive = $user->isSiswa() && $user->student && $user->student->isActive();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>{{ isset($title) ? $title . ' | ' : '' }}SIA MTs</title>

    <!-- Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface text-ink font-sans antialiased min-h-screen" x-data="{ sidebarOpen: false }">
    <x-toast />

    <!-- Mobile Off-Canvas Backdrop -->
    <div
        x-show="sidebarOpen"
        x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-ink/50 lg:hidden"
        style="display: none;"
    ></div>

    <!-- Sidebar Container -->
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed top-0 bottom-0 left-0 z-50 w-64 bg-primary text-white transition-transform duration-300 ease-in-out flex flex-col shadow-xl"
    >
        <!-- Sidebar Brand / Header -->
        <div class="flex h-16 items-center justify-between px-5 border-b border-primary-dark bg-primary-dark/40">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                <x-school-logo class="size-9 bg-white/10 p-1" :school="$school" />
                <div class="truncate">
                    <span class="block text-sm font-bold tracking-tight text-white truncate">
                        {{ $school->name }}
                    </span>
                    <span class="block text-[10px] text-white/70 uppercase tracking-widest font-semibold">
                        {{ $user->role->label() }}
                    </span>
                </div>
            </a>
            <button
                type="button"
                @click="sidebarOpen = false"
                class="lg:hidden text-white/70 hover:text-white p-1"
                aria-label="Tutup menu"
            >
                <x-icon name="x-mark" class="size-5" />
            </button>
        </div>

        <!-- Sidebar Navigation Items -->
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
            <!-- GROUP: UTAMA -->
            <div>
                <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-white/50">
                    Menu Utama
                </p>
                <div class="space-y-1">
                    @if($user->isSuperAdmin() || $user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="home" class="size-5 shrink-0" />
                            <span>Dashboard</span>
                        </a>
                    @elseif($user->isGuru())
                        <a href="{{ route('guru.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('guru.dashboard') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="home" class="size-5 shrink-0" />
                            <span>Dashboard</span>
                        </a>
                    @else
                        <a href="{{ route('siswa.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('siswa.dashboard') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="home" class="size-5 shrink-0" />
                            <span>Dashboard</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- ROLE: SUPERADMIN & ADMIN -->
            @if($user->isSuperAdmin() || $user->isAdmin())
                <!-- PPDB & KESISWAAN -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-white/50">
                        PPDB & Kesiswaan
                    </p>
                    <div class="space-y-1">
                        <a href="{{ route('admin.ppdb.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.ppdb.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="document-check" class="size-5 shrink-0" />
                            <span>Pendaftar PPDB</span>
                        </a>
                        <a href="{{ route('admin.students.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.students.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="academic-cap" class="size-5 shrink-0" />
                            <span>Data Siswa</span>
                        </a>
                    </div>
                </div>

                <!-- KEUANGAN / SPP -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-white/50">
                        Keuangan SPP
                    </p>
                    <div class="space-y-1">
                        <a href="{{ route('admin.spp-bills.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.spp-bills.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="banknote" class="size-5 shrink-0" />
                            <span>Tagihan SPP</span>
                        </a>
                        <a href="{{ route('admin.spp-payments.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.spp-payments.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="credit-card" class="size-5 shrink-0" />
                            <span>Pembayaran SPP</span>
                        </a>
                    </div>
                </div>

                <!-- LAPORAN -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-white/50">
                        Laporan & Rekap
                    </p>
                    <div class="space-y-1">
                        <a href="{{ route('admin.reports.payments') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.reports.payments') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="chart-bar" class="size-4 shrink-0" />
                            <span>Rekap Pembayaran</span>
                        </a>
                        <a href="{{ route('admin.reports.arrears') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.reports.arrears') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="document-text" class="size-4 shrink-0" />
                            <span>Daftar Tunggakan</span>
                        </a>
                        <a href="{{ route('admin.reports.ppdb') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.reports.ppdb') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="folder" class="size-4 shrink-0" />
                            <span>Rekap PPDB</span>
                        </a>
                    </div>
                </div>

                <!-- KONTEN PORTAL -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-white/50">
                        Konten Portal
                    </p>
                    <div class="space-y-1">
                        <a href="{{ route('admin.announcements.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.announcements.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="newspaper" class="size-4 shrink-0" />
                            <span>Berita & Pengumuman</span>
                        </a>
                        @if($user->isSuperAdmin())
                            <a href="{{ route('admin.gallery.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.gallery.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="photo" class="size-4 shrink-0" />
                                <span>Galeri Foto</span>
                            </a>
                            <a href="{{ route('admin.school-profile.edit') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.school-profile.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="building-library" class="size-4 shrink-0" />
                                <span>Profil Sekolah</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- KHUSUS SUPERADMIN: MASTER DATA & USER -->
                @if($user->isSuperAdmin())
                    <div>
                        <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-white/50">
                            Master Data & Akun
                        </p>
                        <div class="space-y-1">
                            <a href="{{ route('admin.academic-years.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.academic-years.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="calendar" class="size-4 shrink-0" />
                                <span>Tahun Ajaran</span>
                            </a>
                            <a href="{{ route('admin.classrooms.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.classrooms.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="building-library" class="size-4 shrink-0" />
                                <span>Kelas / Rombel</span>
                            </a>
                            <a href="{{ route('admin.ppdb-waves.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.ppdb-waves.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="clock" class="size-4 shrink-0" />
                                <span>Gelombang PPDB</span>
                            </a>
                            <a href="{{ route('admin.ppdb-tracks.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.ppdb-tracks.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="folder" class="size-4 shrink-0" />
                                <span>Jalur PPDB</span>
                            </a>
                            <a href="{{ route('admin.ppdb-quotas.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.ppdb-quotas.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="users" class="size-4 shrink-0" />
                                <span>Kuota PPDB</span>
                            </a>
                            <a href="{{ route('admin.spp-tariffs.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.spp-tariffs.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="credit-card" class="size-4 shrink-0" />
                                <span>Tarif SPP</span>
                            </a>
                            <a href="{{ route('admin.teachers.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.teachers.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="user" class="size-4 shrink-0" />
                                <span>Data Guru</span>
                            </a>
                            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="cog" class="size-4 shrink-0" />
                                <span>Manajemen Akun</span>
                            </a>
                        </div>
                    </div>
                @endif
            @endif

            <!-- ROLE: GURU -->
            @if($user->isGuru())
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-white/50">
                        Akademik & Kelas
                    </p>
                    <div class="space-y-1">
                        <a href="{{ route('guru.classes.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('guru.classes.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="building-library" class="size-5 shrink-0" />
                            <span>Kelas Saya & SPP</span>
                        </a>
                    </div>
                </div>
            @endif

            <!-- ROLE: SISWA -->
            @if($user->isSiswa())
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-white/50">
                        Layanan Siswa
                    </p>
                    <div class="space-y-1">
                        <a href="{{ route('siswa.ppdb.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('siswa.ppdb.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                            <x-icon name="document-text" class="size-5 shrink-0" />
                            <span>Status PPDB & Berkas</span>
                        </a>

                        @if($isStudentActive)
                            <a href="{{ route('siswa.profile') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('siswa.profile') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="academic-cap" class="size-5 shrink-0" />
                                <span>Profil Santri</span>
                            </a>
                            <a href="{{ route('siswa.spp.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('siswa.spp.*') ? 'bg-white text-primary font-bold shadow-xs' : 'text-white/85 hover:bg-primary-dark hover:text-white' }}">
                                <x-icon name="banknote" class="size-5 shrink-0" />
                                <span>Tagihan & Kartu SPP</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        </nav>

        <!-- Sidebar Footer -->
        <div class="p-3 border-t border-primary-dark bg-primary-dark/30">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold text-white/80 hover:bg-white/10 transition">
                <x-icon name="arrow-right" class="size-4" />
                <span>Buka Portal Publik</span>
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="lg:pl-64 flex flex-col min-h-screen">
        <!-- Topbar -->
        <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between border-b border-line bg-white px-4 md:px-6 shadow-xs">
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    @click="sidebarOpen = true"
                    class="lg:hidden p-2 text-ink hover:bg-surface rounded-lg focus:outline-none"
                    aria-label="Buka menu navigasi"
                >
                    <x-icon name="bars-3" class="size-6 text-muted" />
                </button>

                <!-- Breadcrumb or App Title -->
                <div class="hidden sm:block text-xs font-medium text-muted">
                    <span>Sistem Informasi Akademik</span>
                    <span class="mx-1.5 text-slate-300">/</span>
                    <span class="text-ink font-semibold">{{ $school->name }}</span>
                </div>
            </div>

            <!-- Topbar Right Items -->
            <div class="flex items-center gap-4">
                <!-- Hijri & Gregorian Date -->
                <div class="hidden md:flex items-center gap-2 text-xs font-medium text-muted bg-surface px-3 py-1.5 rounded-lg border border-line">
                    <x-icon name="calendar" class="size-4 text-primary" />
                    <x-hijri-date />
                </div>

                <!-- User Dropdown (Alpine) -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button
                        type="button"
                        @click="open = !open"
                        class="flex items-center gap-2.5 rounded-full p-1 text-sm focus:outline-none hover:bg-surface transition"
                        aria-expanded="false"
                    >
                        <div class="flex size-9 items-center justify-center rounded-full bg-primary text-white text-xs font-bold uppercase shadow-xs">
                            {{ substr($user->name, 0, 2) }}
                        </div>
                        <div class="hidden md:block text-left text-xs">
                            <span class="block font-semibold text-ink leading-tight">{{ $user->name }}</span>
                            <span class="block text-muted text-[11px]">{{ $user->role->label() }}</span>
                        </div>
                        <x-icon name="chevron-right" class="size-3.5 text-muted hidden md:block transform rotate-90" />
                    </button>

                    <!-- Dropdown Panel -->
                    <div
                        x-show="open"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute right-0 z-50 mt-2 w-56 origin-top-right rounded-xl bg-white p-1.5 shadow-lg border border-line"
                        style="display: none;"
                    >
                        <div class="px-3 py-2 border-b border-line mb-1">
                            <p class="text-xs font-semibold text-ink">{{ $user->name }}</p>
                            <p class="text-[11px] text-muted truncate">{{ $user->email }}</p>
                            <span class="badge badge-success text-[10px] mt-1">{{ $user->role->label() }}</span>
                        </div>

                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-ink hover:bg-surface rounded-lg transition">
                            <x-icon name="user" class="size-4 text-muted" />
                            <span>Pengaturan Akun</span>
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 text-xs font-medium text-danger hover:bg-danger-soft rounded-lg transition text-left">
                                <x-icon name="arrow-left-on-rectangle" class="size-4" />
                                <span>Keluar Sistem</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1 p-4 md:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            {{ $slot }}
        </main>
    </div>
</body>
</html>
