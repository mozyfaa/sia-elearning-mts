@php
    use App\Enums\UserRole;
    use App\Enums\StudentStatus;
    $user = auth()->user();
    $school = \App\Models\SchoolProfile::first();
    $schoolName = $school?->name ?? 'Madrasah';
    $isActiveStudent = $user->role === UserRole::SISWA && $user->student?->status === StudentStatus::ACTIVE;
    $admin = in_array($user->role, [UserRole::SUPERADMIN, UserRole::ADMIN], true);
    $dashboard = $admin ? 'admin.dashboard' : ($user->role === UserRole::GURU ? 'guru.dashboard' : 'siswa.dashboard');
    $menus = ['Utama' => [[$dashboard, 'Dasbor', 'home']]];
    if ($admin) {
        $menus['Akademik'] = [['admin.ppdb.index','Pendaftar PPDB','document-check'],['admin.exams.index','Tes Seleksi PPDB','document-text'],['admin.students.index','Siswa','users']];
        $menus['SPP'] = [['admin.spp-bills.index','Tagihan','banknote'],['admin.spp-payments.index','Pembayaran','credit-card']];
        $menus['Laporan'] = [['admin.reports.payments','Pembayaran SPP','chart-bar'],['admin.reports.arrears','Tunggakan','document-text'],['admin.reports.ppdb','Pendaftar','folder']];
        $menus['Konten'] = [['admin.announcements.index','Berita','newspaper']];
    }
    if ($user->role === UserRole::SUPERADMIN) {
        $menus['Konten'][] = ['admin.gallery.index','Galeri','photo'];
        $menus['Konten'][] = ['admin.school-profile.edit','Profil Sekolah','building-library'];
        $menus['Master Data'] = [['admin.academic-years.index','Tahun Ajaran','calendar'],['admin.classrooms.index','Kelas','academic-cap'],['admin.ppdb-waves.index','Gelombang','calendar'],['admin.ppdb-tracks.index','Jalur','folder'],['admin.ppdb-quotas.index','Kuota','users'],['admin.spp-tariffs.index','Tarif SPP','banknote']];
        $menus['Pengguna'] = [['admin.users.index','Akun','user'],['admin.teachers.index','Guru','academic-cap']];
    } elseif ($user->role === UserRole::GURU) {
        $menus['Akademik'] = [['guru.classes.index','Kelas Saya','academic-cap']];
    } elseif ($user->role === UserRole::SISWA) {
        $menus['Layanan Siswa'] = $isActiveStudent
            ? [['siswa.profile','Profil','user'],['siswa.spp.index','Tagihan SPP','banknote'],['siswa.spp.history','Riwayat Pembayaran','clock'],['siswa.ppdb.index','Status PPDB','document-check']]
            : [['siswa.ppdb.index','Status PPDB','document-check'],['siswa.ppdb.index','Berkas','folder']];
        $menus['Layanan Siswa'][] = ['siswa.ppdb.exam.index','Tes Seleksi PPDB','document-text'];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Dasbor' }} | {{ $schoolName }}</title>
    @include('layouts.fonts')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="dashboard-shell" x-data="{ sidebar: false, desktop: window.innerWidth >= 1024 }" @resize.window="desktop = window.innerWidth >= 1024" @keydown.escape.window="sidebar = false">
    <x-page-loader />
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:bg-white focus:p-4">Lewati ke konten</a>
    <x-toast />
    {{ $toast ?? '' }}
    <button x-cloak x-show="sidebar" @click="sidebar = false" class="fixed inset-0 z-40 bg-ink/50 lg:hidden" aria-label="Tutup menu"></button>
    <aside id="sidebar" :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" class="dashboard-sidebar fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-primary-dark text-white transition-transform" :inert="!sidebar && !desktop">
        <div class="flex min-h-[4.5rem] shrink-0 items-center gap-3 border-b border-white/15 bg-ink/15 px-4 py-3">
            <a href="{{ route($dashboard) }}" class="group flex min-w-0 flex-1 items-center gap-3 rounded-xl focus-visible:outline-white">
                <x-school-logo :school="$school" :framed="true" class="size-11" />
                <span class="min-w-0 flex-1">
                    <span class="block line-clamp-2 text-[13px] font-bold leading-snug tracking-tight text-white">{{ $schoolName }}</span>
                    <span class="mt-0.5 block text-[11px] font-medium uppercase tracking-wider text-secondary/80">SIA &amp; PPDB</span>
                </span>
            </a>
            <button type="button" @click="sidebar = false" class="flex size-11 shrink-0 items-center justify-center rounded-xl text-white/80 transition hover:bg-white/15 hover:text-white focus-visible:outline-white lg:hidden" aria-label="Tutup menu"><x-icon name="x-mark" /></button>
        </div>
        <nav aria-label="Menu utama" data-sidebar-scroll data-sidebar-role="{{ $user->role->value }}" data-sidebar-user="{{ $user->getKey() }}" data-sidebar-id="dashboard" class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
            @foreach($menus as $group => $items)
                <div>
                    <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-white/60">{{ $group }}</p>
                    <div class="space-y-0.5">
                        @foreach($items as [$routeName, $label, $icon])
                            @if(Route::has($routeName))
                            @php $isActive = request()->routeIs($routeName); @endphp
                            <a href="{{ route($routeName) }}" @if($isActive) aria-current="page" @endif class="group flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors focus-visible:outline-white {{ $isActive ? 'bg-white font-semibold text-primary-dark shadow-xs' : 'font-medium text-white/85 hover:bg-white/12 hover:text-white' }}">
                                <x-icon :name="$icon" class="size-5 shrink-0 {{ $isActive ? 'text-primary' : 'text-white/70 transition-colors group-hover:text-white' }}" />
                                <span class="min-w-0 truncate">{{ $label }}</span>
                            </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>
        <div class="shrink-0 border-t border-white/15 p-3">
            <a href="{{ route('home') }}" class="group flex min-h-11 items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm font-medium text-white/85 transition-colors hover:bg-white/12 hover:text-white focus-visible:outline-white">
                <span class="flex items-center gap-3"><x-icon name="building-library" class="size-5 shrink-0 text-white/70 transition-colors group-hover:text-white" /><span>Portal Publik</span></span>
                <x-icon name="arrow-right" class="size-4 shrink-0 text-white/60 transition-transform group-hover:translate-x-0.5 group-hover:text-white" />
            </a>
        </div>
    </aside>
    <script>
            // Restore before the deferred Vite bundle loads to avoid a visible jump.
            (() => {
                const menu = document.currentScript.previousElementSibling.querySelector('[data-sidebar-scroll]');
                if (!window.matchMedia('(min-width: 1024px)').matches) return;
                try {
                    const { sidebarRole, sidebarUser, sidebarId } = menu.dataset;
                    const raw = sessionStorage.getItem(`sia:sidebar-scroll:v1:${sidebarRole}:${sidebarUser}:${sidebarId}`);
                    if (raw === null || raw.trim() === '') return;
                    const value = Number(raw);
                    if (Number.isFinite(value) && value >= 0) menu.scrollTop = Math.min(value, Math.max(0, menu.scrollHeight - menu.clientHeight));
                } catch { /* Storage is optional. */ }
            })();
    </script>
    <div class="min-w-0 lg:pl-64">
        <header class="dashboard-topbar sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-line bg-white/95 px-4 backdrop-blur-xs md:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-2.5">
                <button type="button" @click="sidebar = !sidebar" :aria-expanded="sidebar" aria-controls="sidebar" class="btn-ghost min-h-11 min-w-11 shrink-0 p-2 lg:hidden" aria-label="Buka menu"><x-icon name="bars-3" /></button>
                <span class="hidden h-5 w-1 shrink-0 rounded-full bg-primary lg:block" aria-hidden="true"></span>
                <span class="truncate text-sm font-bold tracking-tight text-ink sm:text-base">{{ $title ?? 'Dasbor' }}</span>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <div class="hidden items-center gap-2 rounded-full border border-line bg-surface px-3 py-1.5 text-xs font-medium text-muted md:inline-flex">
                    <x-icon name="calendar" class="size-4 shrink-0 text-primary" />
                    <x-hijri-date class="max-w-xs truncate lg:max-w-sm" />
                </div>
                <span class="hidden h-6 w-px bg-line md:block" aria-hidden="true"></span>
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="profil-menu" class="flex min-h-11 items-center gap-2.5 rounded-xl px-1.5 py-1 transition hover:bg-surface focus-visible:outline-2 focus-visible:outline-primary" aria-label="Menu profil">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-secondary text-sm font-bold text-primary-dark ring-1 ring-primary/15">{{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}</span>
                        <span class="hidden max-w-44 text-left md:block">
                            <span class="block truncate text-sm font-semibold leading-tight text-ink">{{ $user->name }}</span>
                            <span class="block truncate text-xs leading-tight text-muted">{{ $user->role->label() }}</span>
                        </span>
                        <x-icon name="chevron-down" class="hidden size-4 shrink-0 text-muted transition-transform md:block" x-bind:class="open ? 'rotate-180' : ''" />
                    </button>
                    <div id="profil-menu" x-cloak x-show="open" x-transition class="absolute right-0 mt-2 w-64 max-w-[calc(100vw-2rem)] rounded-2xl border border-line bg-white p-2 shadow-lg ring-1 ring-ink/5">
                        <div class="mb-2 rounded-xl border border-line/70 bg-surface px-3 py-2.5">
                            <p class="truncate text-sm font-semibold text-ink">{{ $user->name }}</p>
                            <p class="mt-0.5 truncate text-xs text-muted">{{ $user->email }}</p>
                            <span class="badge-success mt-2">{{ $user->role->label() }}</span>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="btn-ghost w-full justify-start text-sm font-medium text-ink">
                            <x-icon name="user" class="size-4 text-muted" />
                            <span>Profil Akun</span>
                        </a>
                        <div class="my-1.5 border-t border-line"></div>
                        <form data-page-loader-submit method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn-ghost w-full justify-start text-sm font-medium text-danger hover:bg-danger-soft">
                                <x-icon name="arrow-left-on-rectangle" class="size-4" />
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        <main id="konten-utama" class="dashboard-content mx-auto w-full min-w-0 max-w-7xl p-4 md:p-6">{{ $slot }}</main>
    </div>
    @stack('scripts')
</body>
</html>
