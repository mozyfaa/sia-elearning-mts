@php
    $telHref = is_string($school->phone) ? preg_replace('/[^0-9+]/', '', $school->phone) : '';
    $validEmail = is_string($school->email) && filter_var(trim($school->email), FILTER_VALIDATE_EMAIL) ? trim($school->email) : null;
    $mapsQuery = trim(($school->official_name ?: $school->name) . ', ' . ($school->address ?? ''), ', ');
    $mapsUrl = $school->address ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mapsQuery) : null;
    $ppdbSteps = [
        ['Isi Data', 'Isi formulir PPDB daring, pilih gelombang dan jalur, lalu buat akun pendaftar.'],
        ['Unggah Berkas', 'Unggah dokumen wajib (KK, Akta, Ijazah/SKL, Pas Foto, Rapor) melalui dasbor.'],
        ['Verifikasi', 'Panitia memeriksa kelengkapan berkas serta tahapan seleksi yang ditetapkan madrasah.'],
        ['Hasil Pendaftaran', 'Pantau status penerimaan dan unduh bukti pendaftaran resmi di dasbor Anda.'],
    ];
    $hasHeadmasterPhoto = is_string($school->headmaster_photo) && ! str_contains($school->headmaster_photo, '..') && file_exists(public_path('storage/'.$school->headmaster_photo));
@endphp
<x-layouts.public :title="$pageTitle" :metaDescription="$metaDescription">
    <section class="public-hero relative overflow-hidden bg-primary-dark py-12 text-white md:py-20">
        <div class="pointer-events-none absolute inset-0 opacity-[0.04]" aria-hidden="true"><svg class="h-full w-full"><defs><pattern id="madrasah-pattern" width="48" height="48" patternUnits="userSpaceOnUse"><path d="M24 0 48 24 24 48 0 24Z" fill="none" stroke="currentColor" /></pattern></defs><rect width="100%" height="100%" fill="url(#madrasah-pattern)" /></svg></div>
        <div class="hero-content relative mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="hero-copy min-w-0">
                @if($activeWave)<span class="badge-gold mb-6">Pendaftaran {{ $activeWave->name }} Dibuka</span>@endif
                <p class="mb-3 text-sm font-semibold text-white/85">{{ $academicYear ? 'Tahun Ajaran '.$academicYear->name : 'Portal Informasi Madrasah' }}</p>
                <h1 class="max-w-3xl text-3xl font-extrabold leading-tight md:text-5xl">{{ $school->official_name ?: $school->name }}</h1>
                <p class="mt-5 max-w-2xl text-base leading-relaxed text-white/90">{{ \Illuminate\Support\Str::words($school->welcome_message ?: 'Selamat datang di portal informasi madrasah.', 24, '…') }}</p>
                @if($school->npsn || $school->school_status || $school->accreditation)
                    <div class="mt-5 flex flex-wrap gap-2 sm:hidden">
                        @if($school->npsn)<span class="rounded-full border border-white/25 bg-white/10 px-3 py-1 text-xs font-semibold text-white">NPSN {{ $school->npsn }}</span>@endif
                        @if($school->school_status)<span class="rounded-full border border-white/25 bg-white/10 px-3 py-1 text-xs font-semibold text-white">{{ $school->school_status }}</span>@endif
                        @if($school->accreditation)<span class="rounded-full border border-white/25 bg-white/10 px-3 py-1 text-xs font-semibold text-white">Akreditasi {{ $school->accreditation }}</span>@endif
                    </div>
                @endif
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    @if($activeWave)<a href="{{ route('ppdb.register') }}" class="btn-accent btn-lg">Daftar PPDB <x-icon name="arrow-right" /></a>@endif
                    <a href="{{ route('ppdb.info') }}" class="btn-outline border-white text-white hover:bg-white/12">Info PPDB</a>
                </div>
            </div>
            <div class="hero-identity hidden sm:block">
                <x-school-logo :school="$school" :framed="true" class="mx-auto size-24 p-2 md:size-28" />
                <p class="mt-5 text-xs font-semibold uppercase tracking-[0.16em] text-secondary/90">Identitas Resmi Madrasah</p>
                <p class="mt-2 text-lg font-extrabold leading-snug text-white md:text-xl">{{ $school->official_name ?: $school->name }}</p>
                @if($school->npsn || $school->school_status || $school->accreditation)
                    <dl class="mt-5 grid grid-cols-3 gap-2 border-t border-white/20 pt-4 text-center">
                        <div class="rounded-xl bg-white/10 px-2 py-2.5">
                            <dt class="text-[11px] font-medium text-white/75">NPSN</dt>
                            <dd class="mt-0.5 text-xs font-bold tabular-nums text-white">{{ $school->npsn ?: '—' }}</dd>
                        </div>
                        <div class="rounded-xl bg-white/10 px-2 py-2.5">
                            <dt class="text-[11px] font-medium text-white/75">Status</dt>
                            <dd class="mt-0.5 text-xs font-bold text-white">{{ $school->school_status ?: '—' }}</dd>
                        </div>
                        <div class="rounded-xl bg-white/10 px-2 py-2.5">
                            <dt class="text-[11px] font-medium text-white/75">Akreditasi</dt>
                            <dd class="mt-0.5 text-xs font-bold text-white">{{ $school->accreditation ?: '—' }}</dd>
                        </div>
                    </dl>
                    @if($school->accreditation_sk)
                        <p class="mt-3 text-xs text-white/75">SK: {{ $school->accreditation_sk }}</p>
                    @endif
                @endif
            </div>
        </div>
    </section>

    <section class="bg-secondary py-12 md:py-20" aria-labelledby="statistik-title">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div data-reveal>
                <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="statistik-title" class="text-xl font-bold md:text-2xl">Madrasah dalam Angka</h2>
                    @if($school->accreditation)<span class="badge-success bg-white ring-1 ring-primary/20">Akreditasi {{ $school->accreditation }}</span>@endif
                </div>
                <p class="mb-6 text-sm text-muted">Rombel dan pendaftar dihitung untuk {{ $academicYear ? 'tahun ajaran '.$academicYear->name : 'tahun ajaran aktif yang belum ditetapkan' }}.</p>
            </div>
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <x-stat-card data-reveal data-reveal-delay="0" label="Siswa Aktif" color="primary" :value="$stats['students']" icon="users" />
                <x-stat-card data-reveal data-reveal-delay="60" label="Guru" color="info" :value="$stats['teachers']" icon="academic-cap" />
                <x-stat-card data-reveal data-reveal-delay="120" label="Rombel" color="info" :value="$stats['classrooms']" icon="building-library" />
                <x-stat-card data-reveal data-reveal-delay="180" label="Pendaftar PPDB" color="accent" :value="$stats['ppdb_applicants']" icon="document-check" />
            </div>
        </div>
    </section>

    <section class="bg-surface py-12 md:py-20" aria-labelledby="sambutan-title">
        <div class="mx-auto grid w-full max-w-6xl items-start gap-8 px-4 sm:px-6 md:grid-cols-[minmax(0,18rem)_minmax(0,1fr)] lg:gap-10 lg:px-8">
            <div data-reveal class="card overflow-hidden p-5 text-center">
                @if($hasHeadmasterPhoto)
                    <img src="{{ asset('storage/'.$school->headmaster_photo) }}" alt="{{ $school->headmaster_name ?: 'Kepala Madrasah' }}" loading="lazy" class="mx-auto aspect-square w-full max-w-64 rounded-xl object-cover">
                @else
                    <div class="flex flex-col items-center justify-center rounded-2xl border border-primary/15 bg-secondary px-6 py-8">
                        <x-school-logo :school="$school" :framed="true" class="mx-auto size-24 p-2" />
                        <span class="mt-4 text-xs font-semibold uppercase tracking-wider text-primary-dark">Pimpinan Madrasah</span>
                    </div>
                @endif
                <p class="mt-4 text-base font-bold text-ink">{{ $school->headmaster_name ?: 'Kepala Madrasah' }}</p>
                <p class="mt-0.5 text-sm font-medium text-primary">Kepala Madrasah</p>
                <p class="mt-2 border-t border-line pt-2.5 text-xs text-muted">{{ $school->official_name ?: $school->name }}</p>
            </div>
            <div data-reveal data-reveal-delay="80" class="card min-w-0">
                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-primary">Sambutan Kepala Madrasah</p>
                <h2 id="sambutan-title" class="text-xl font-bold text-ink md:text-2xl">Assalamu'alaikum Warahmatullahi Wabarakatuh</h2>
                @if($school->welcome_message)
                    <p class="mt-5 whitespace-pre-line text-base leading-7 text-ink/90">{{ $school->welcome_message }}</p>
                @else
                    <p class="mt-5 text-sm text-muted">Sambutan kepala madrasah akan segera tersedia.</p>
                @endif
                <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-line pt-5">
                    <a href="{{ route('profile.school') }}" class="btn-outline">Profil Madrasah <x-icon name="arrow-right" class="size-4" /></a>
                    <a href="{{ route('profile.school') }}#visi-misi" class="btn-ghost text-primary">Visi &amp; Misi</a>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-secondary py-12 md:py-20" aria-labelledby="alur-ppdb-title">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div data-reveal class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="alur-ppdb-title" class="text-xl font-bold md:text-2xl">Alur PPDB</h2>
                    <p class="mt-1 text-sm text-muted">Empat langkah pendaftaran peserta didik baru secara daring dan terverifikasi.</p>
                </div>
                <a href="{{ route('ppdb.info') }}" class="btn-ghost text-primary">Info &amp; Kuota PPDB <x-icon name="arrow-right" class="size-4" /></a>
            </div>
            <ol class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($ppdbSteps as [$stepTitle, $stepDesc])
                    <li data-reveal data-reveal-delay="{{ $loop->index * 60 }}" class="flex flex-col rounded-2xl border border-primary/10 bg-white p-5 shadow-card">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-extrabold text-white">{{ $loop->iteration }}</span>
                        <h3 class="mt-4 text-base font-bold text-ink">{{ $stepTitle }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $stepDesc }}</p>
                    </li>
                @endforeach
            </ol>
            @if($school->ppdb_flow)
                <div data-reveal data-reveal-delay="120" class="card border-primary/15">
                    <h3 class="mb-3 flex items-center gap-2 text-base font-bold text-primary-dark">
                        <x-icon name="document-check" class="size-5 shrink-0 text-primary" />
                        <span>Rincian Tahapan Pendaftaran</span>
                    </h3>
                    <p class="whitespace-pre-line text-sm leading-7 text-ink/90 sm:text-base">{{ $school->ppdb_flow }}</p>
                    <div class="mt-5 flex flex-wrap items-center gap-3 border-t border-line pt-5">
                        <a href="{{ route('ppdb.info') }}" class="btn-outline">Lihat Panduan &amp; Kuota PPDB</a>
                        @if($activeWave)<a href="{{ route('ppdb.register') }}" class="btn-accent">Daftar PPDB <x-icon name="arrow-right" class="size-4" /></a>@endif
                    </div>
                </div>
            @else
                <div data-reveal data-reveal-delay="120">
                    <x-empty-state icon="document-check" title="Alur pendaftaran belum tersedia" description="Silakan pantau informasi PPDB atau hubungi madrasah." actionLabel="Lihat Panduan PPDB" :actionUrl="route('ppdb.info')" />
                </div>
            @endif
        </div>
    </section>

    <section class="bg-surface py-12 md:py-20" aria-labelledby="berita-title">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div data-reveal class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="berita-title" class="text-xl font-bold md:text-2xl">Berita Terbaru</h2>
                    <p class="mt-1 text-sm text-muted">Pengumuman resmi, agenda, dan kabar kegiatan terbaru madrasah.</p>
                </div>
                <a href="{{ route('news.index') }}" class="btn-ghost text-primary">Lihat Semua <x-icon name="arrow-right" class="size-4" /></a>
            </div>
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse($latestNews as $news)
                    <div data-reveal data-reveal-delay="{{ ($loop->index % 3) * 60 }}" class="grid min-w-0">
                        @include('public.partials.news-card')
                    </div>
                @empty
                    <div data-reveal class="col-span-full">
                        <x-empty-state icon="newspaper" title="Belum ada berita" description="Berita dan pengumuman resmi madrasah akan ditampilkan di sini." actionLabel="Buka Halaman Berita" :actionUrl="route('news.index')" />
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="bg-secondary py-12 md:py-20" aria-labelledby="galeri-title">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div data-reveal class="mb-6">
                <h2 id="galeri-title" class="text-xl font-bold md:text-2xl">Galeri Kegiatan</h2>
                <p class="mt-1 text-sm text-muted">Dokumentasi kegiatan belajar, keagamaan, dan prestasi peserta didik.</p>
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                @forelse($gallery as $item)
                    <figure data-reveal data-reveal-delay="{{ ($loop->index % 4) * 60 }}" class="card min-w-0 p-2.5">
                        <img src="{{ asset('storage/'.$item->image) }}" alt="{{ $item->title }}" loading="lazy" class="aspect-square w-full rounded-xl bg-surface object-cover">
                        <figcaption class="mt-2.5 px-1 text-sm font-medium text-ink">{{ $item->title }}</figcaption>
                    </figure>
                @empty
                    <div data-reveal class="col-span-full">
                        <x-empty-state icon="photo" title="Galeri kegiatan sedang diperbarui" description="Dokumentasi kegiatan madrasah akan tampil di sini setelah dipublikasikan pengelola." actionLabel="Lihat Profil Madrasah" :actionUrl="route('profile.school')" />
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="bg-surface py-12 md:py-20" aria-labelledby="kontak-title">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div data-reveal class="mb-6">
                <h2 id="kontak-title" class="text-xl font-bold md:text-2xl">Kontak &amp; Layanan</h2>
                <p class="mt-1 text-sm text-muted">Hubungi atau kunjungi madrasah pada jam pelayanan berikut.</p>
            </div>
            <div class="grid items-stretch gap-5 md:grid-cols-3">
                <article data-reveal data-reveal-delay="0" class="card flex min-w-0 flex-col justify-between gap-5">
                    <div>
                        <div class="mb-4 flex size-11 items-center justify-center rounded-xl border border-primary/15 bg-secondary text-primary-dark">
                            <x-icon name="map-pin" class="size-5" />
                        </div>
                        <h3 class="text-base font-bold text-ink">Alamat Madrasah</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $school->address ?: 'Informasi alamat belum tersedia.' }}</p>
                    </div>
                    @if($mapsUrl)
                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="btn-outline w-full sm:w-auto sm:self-start">
                            <span>Buka di Google Maps</span>
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    @endif
                </article>

                <article data-reveal data-reveal-delay="60" class="card flex min-w-0 flex-col justify-between gap-5">
                    <div>
                        <div class="mb-4 flex size-11 items-center justify-center rounded-xl border border-primary/15 bg-secondary text-primary-dark">
                            <x-icon name="phone" class="size-5" />
                        </div>
                        <h3 class="text-base font-bold text-ink">Telepon &amp; Email</h3>
                        <dl class="mt-3 space-y-3 text-sm">
                            <div>
                                <dt class="text-xs font-medium text-muted">Telepon / WhatsApp</dt>
                                <dd class="mt-0.5 font-semibold text-ink">
                                    @if($telHref !== '')
                                        <a href="tel:{{ $telHref }}" class="tabular-nums text-primary-dark hover:underline">{{ $school->phone }}</a>
                                    @else
                                        <span>{{ $school->phone ?: 'Informasi belum tersedia.' }}</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-muted">Email Resmi</dt>
                                <dd class="mt-0.5 break-all font-semibold text-ink">
                                    @if($validEmail)
                                        <a href="mailto:{{ $validEmail }}" class="text-primary-dark hover:underline">{{ $validEmail }}</a>
                                    @else
                                        <span>{{ $school->email ?: 'Informasi belum tersedia.' }}</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>
                </article>

                <article data-reveal data-reveal-delay="120" class="card flex min-w-0 flex-col justify-between gap-5">
                    <div>
                        <div class="mb-4 flex size-11 items-center justify-center rounded-xl border border-primary/15 bg-secondary text-primary-dark">
                            <x-icon name="clock" class="size-5" />
                        </div>
                        <h3 class="text-base font-bold text-ink">Jam Layanan</h3>
                        <p class="mt-2 text-sm font-semibold leading-relaxed text-ink">{{ $school->service_hours ?: 'Informasi belum tersedia.' }}</p>
                        <p class="mt-2 text-xs leading-relaxed text-muted">Layanan informasi akademik, administrasi, dan konsultasi pendaftaran peserta didik baru.</p>
                    </div>
                    <a href="{{ route('ppdb.info') }}" class="btn-outline w-full sm:w-auto sm:self-start">
                        <span>Info PPDB</span>
                        <x-icon name="arrow-right" class="size-4" />
                    </a>
                </article>
            </div>
        </div>
    </section>
</x-layouts.public>
