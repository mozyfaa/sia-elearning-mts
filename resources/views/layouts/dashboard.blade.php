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
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/20 px-4">
            <x-school-logo :school="$school" class="size-10" />
            <a href="{{ route($dashboard) }}" class="min-w-0 flex-1 truncate text-sm font-bold">{{ $schoolName }}</a>
            <button @click="sidebar = false" class="btn-ghost text-white lg:hidden" aria-label="Tutup menu"><x-icon name="x-mark" /></button>
        </div>
        <nav aria-label="Menu utama" data-sidebar-scroll data-sidebar-role="{{ $user->role->value }}" data-sidebar-user="{{ $user->getKey() }}" data-sidebar-id="dashboard" class="flex-1 space-y-6 overflow-y-auto p-3">
            @foreach($menus as $group => $items)
                <div><p class="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-white/50">{{ $group }}</p>
                    @foreach($items as [$routeName, $label, $icon])
                        @if(Route::has($routeName))
                        <a href="{{ route($routeName) }}" @if(request()->routeIs($routeName)) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ request()->routeIs($routeName) ? 'bg-white font-semibold text-primary' : 'text-white/80 hover:bg-primary-dark' }}"><x-icon :name="$icon" /><span>{{ $label }}</span></a>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </nav>
        <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-3 border-t border-white/20 p-4 text-sm text-white/80 hover:bg-primary-dark"><x-icon name="arrow-right" />Portal Publik</a>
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
        <header class="dashboard-topbar sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-line bg-white px-4 md:px-6">
            <div class="flex min-w-0 items-center gap-2"><button @click="sidebar = !sidebar" :aria-expanded="sidebar" aria-controls="sidebar" class="btn-ghost lg:hidden" aria-label="Buka menu"><x-icon name="bars-3" /></button><span class="truncate text-sm font-semibold">{{ $title ?? 'Dasbor' }}</span></div>
            <div class="flex shrink-0 items-center gap-4">
                <x-hijri-date class="hidden max-w-sm text-xs text-muted md:block" />
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button @click="open = !open" :aria-expanded="open" aria-controls="profil-menu" class="flex min-h-11 items-center gap-2 rounded-lg p-1 focus-visible:outline-2 focus-visible:outline-primary" aria-label="Menu profil">
                        <span class="flex size-9 items-center justify-center rounded-full bg-secondary text-sm font-bold text-primary">{{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}</span>
                        <span class="hidden max-w-40 text-left md:block"><span class="block truncate text-sm font-semibold">{{ $user->name }}</span><span class="block text-xs text-muted">{{ $user->role->label() }}</span></span>
                    </button>
                    <div id="profil-menu" x-cloak x-show="open" x-transition class="absolute right-0 mt-2 w-60 rounded-xl border border-line bg-white p-3 shadow-card">
                        <p class="truncate text-sm font-semibold">{{ $user->name }}</p><span class="badge-info my-2">{{ $user->role->label() }}</span>
                        <a href="{{ route('profile.edit') }}" class="btn-ghost w-full justify-start">Profil Akun</a>
                        <form data-page-loader-submit method="POST" action="{{ route('logout') }}">@csrf<button class="btn-ghost w-full justify-start text-danger"><x-icon name="arrow-left-on-rectangle" />Keluar</button></form>
                    </div>
                </div>
            </div>
        </header>
        <main id="konten-utama" class="dashboard-content mx-auto w-full min-w-0 max-w-7xl p-4 md:p-6">{{ $slot }}</main>
    </div>
    @stack('scripts')
</body>
</html>
