<x-layouts.public :title="$pageTitle" :metaDescription="$metaDescription">
    <section class="public-hero relative overflow-hidden bg-primary-dark py-12 text-white md:py-20">
        <div class="pointer-events-none absolute inset-0 opacity-[0.04]" aria-hidden="true"><svg class="h-full w-full"><defs><pattern id="madrasah-pattern" width="48" height="48" patternUnits="userSpaceOnUse"><path d="M24 0 48 24 24 48 0 24Z" fill="none" stroke="currentColor" /></pattern></defs><rect width="100%" height="100%" fill="url(#madrasah-pattern)" /></svg></div>
        <div class="hero-content relative mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="hero-copy">
            @if($activeWave)<span class="badge-gold mb-6">Pendaftaran {{ $activeWave->name }} Dibuka</span>@endif
            <p class="mb-3 text-sm font-semibold text-white/80">{{ $academicYear ? 'Tahun Ajaran '.$academicYear->name : 'Portal Informasi Madrasah' }}</p>
            <h1 class="max-w-3xl text-3xl font-extrabold leading-tight md:text-5xl">{{ $school->official_name ?: $school->name }}</h1>
            <p class="mt-6 max-w-2xl text-base leading-relaxed text-white/90">{{ \Illuminate\Support\Str::limit($school->welcome_message ?: 'Selamat datang di portal informasi madrasah.', 180) }}</p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                @if($activeWave)<a href="{{ route('ppdb.register') }}" class="btn-accent btn-lg">Daftar PPDB <x-icon name="arrow-right" /></a>@endif
                <a href="{{ route('ppdb.info') }}" class="btn-outline border-white text-white hover:bg-primary-dark">Info PPDB</a>
            </div>
            </div>
            <div class="hero-identity hidden sm:block" aria-hidden="true"><x-school-logo :school="$school" class="mx-auto size-28 bg-primary p-4" /><p class="mt-6 text-sm font-semibold uppercase tracking-widest text-white/80">Madrasah Tsanawiyah</p><p class="mt-3 text-xl font-bold">{{ $school->name }}</p>@if($school->accreditation)<p class="mt-5 text-sm text-white/80">Akreditasi {{ $school->accreditation }}</p>@endif</div>
        </div>
    </section>
    <section class="bg-secondary py-12 md:py-20" aria-labelledby="statistik-title">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3"><h2 id="statistik-title" class="text-xl font-bold md:text-2xl">Madrasah dalam Angka</h2>@if($school->accreditation)<span class="badge-success">Akreditasi {{ $school->accreditation }}</span>@endif</div>
            <p class="mb-4 text-sm text-muted">Rombel dan pendaftar dihitung untuk {{ $academicYear ? 'tahun ajaran '.$academicYear->name : 'tahun ajaran aktif yang belum ditetapkan' }}.</p><div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <x-stat-card label="Siswa Aktif" :value="$stats['students']" icon="users" />
                <x-stat-card label="Guru" :value="$stats['teachers']" icon="academic-cap" />
                <x-stat-card label="Rombel" :value="$stats['classrooms']" icon="building-library" />
                <x-stat-card label="Pendaftar PPDB" :value="$stats['ppdb_applicants']" icon="document-check" />
            </div>
        </div>
    </section>
    <section class="bg-surface py-12 md:py-20">
        <div class="mx-auto grid w-full max-w-6xl items-center gap-8 px-4 sm:px-6 md:grid-cols-[1fr_2fr] lg:px-8">
            <div class="card text-center">
                @if($school->headmaster_photo)<img src="{{ asset('storage/'.$school->headmaster_photo) }}" alt="{{ $school->headmaster_name ?: 'Kepala Madrasah' }}" loading="lazy" class="mx-auto aspect-square w-full max-w-64 rounded-xl object-cover">@else<div class="flex aspect-square items-center justify-center rounded-xl bg-secondary text-primary"><x-icon name="user" class="size-20" /></div>@endif
                <p class="mt-4 font-semibold">{{ $school->headmaster_name ?: 'Kepala Madrasah' }}</p><p class="text-sm text-muted">Kepala Madrasah</p>
            </div>
            <div><p class="mb-3 text-sm font-semibold text-primary">Sambutan Kepala Madrasah</p><h2 class="text-xl font-bold md:text-2xl">Assalamu'alaikum Warahmatullahi Wabarakatuh</h2>
                @if($school->welcome_message)<p class="mt-5 whitespace-pre-line text-base leading-7">{{ $school->welcome_message }}</p>@else<p class="mt-5 text-muted">Sambutan kepala madrasah akan segera tersedia.</p>@endif
                <a href="{{ route('profile.school') }}" class="btn-outline mt-6">Profil Madrasah <x-icon name="arrow-right" /></a>
            </div>
        </div>
    </section>
    <section class="bg-secondary py-12 md:py-20">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8"><h2 class="mb-6 text-xl font-bold md:text-2xl">Alur PPDB</h2>            <ol class="mb-6 grid gap-4 md:grid-cols-4">
                @foreach(['Isi Data','Unggah Berkas','Verifikasi','Hasil Pendaftaran'] as $step)
                    <li class="flex items-center gap-3 rounded-xl bg-white p-4"><span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary font-bold text-white">{{ $loop->iteration }}</span><span class="text-sm font-semibold">{{ $step }}</span></li>
                @endforeach
            </ol>
            @if($school->ppdb_flow)<div class="card whitespace-pre-line text-base leading-7">{{ $school->ppdb_flow }}</div>@else<x-empty-state title="Alur pendaftaran belum tersedia" description="Silakan pantau informasi PPDB atau hubungi madrasah." />@endif
            <a href="{{ route('ppdb.info') }}" class="btn-outline mt-6">Lihat Panduan PPDB</a>
        </div>
    </section>
    <section class="bg-surface py-12 md:py-20"><div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3"><h2 class="text-xl font-bold md:text-2xl">Berita Terbaru</h2><a href="{{ route('news.index') }}" class="btn-ghost text-primary">Lihat Semua <x-icon name="arrow-right" /></a></div>
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">@forelse($latestNews as $news) @include('public.partials.news-card') @empty<div class="col-span-full"><x-empty-state title="Belum ada berita" description="Berita dan pengumuman madrasah akan ditampilkan di sini." /></div>@endforelse</div>
    </div></section>
    <section class="bg-secondary py-12 md:py-20"><div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8"><h2 class="mb-6 text-xl font-bold md:text-2xl">Galeri Kegiatan</h2>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">@forelse($gallery as $item)<figure class="min-w-0"><img src="{{ asset('storage/'.$item->image) }}" alt="{{ $item->title }}" loading="lazy" class="aspect-square w-full rounded-xl bg-white object-cover"><figcaption class="mt-2 text-sm text-muted">{{ $item->title }}</figcaption></figure>@empty<div class="col-span-full"><x-empty-state icon="photo" title="Belum ada galeri" description="Dokumentasi kegiatan madrasah akan tersedia di sini." /></div>@endforelse</div>
    </div></section>
    <section class="bg-surface py-12 md:py-20"><div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8"><h2 class="mb-6 text-xl font-bold md:text-2xl">Kontak & Layanan</h2>
        <div class="grid gap-4 md:grid-cols-3">@foreach([['map-pin','Alamat',$school->address],['phone','Telepon & Email',trim(($school->phone ?? '').' · '.($school->email ?? ''),' ·')],['clock','Jam Layanan',$school->service_hours]] as [$icon,$label,$value])<div class="card"><x-icon :name="$icon" class="mb-4 size-6 text-primary" /><h3 class="font-semibold">{{ $label }}</h3><p class="mt-2 text-sm leading-relaxed text-muted">{{ $value ?: 'Informasi belum tersedia.' }}</p></div>@endforeach</div>
    </div></section>
</x-layouts.public>
