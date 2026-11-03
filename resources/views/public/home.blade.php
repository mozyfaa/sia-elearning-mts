<x-layouts.public title="Beranda">
    <!-- 1. HERO SECTION -->
    <section class="relative bg-primary text-white py-16 md:py-24 overflow-hidden border-b border-primary-dark">
        <!-- Background Pattern Deco -->
        <div class="absolute inset-0 opacity-10 pointer-events-none">
            <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                <defs>
                    <pattern id="islamic-geom" width="20" height="20" patternUnits="userSpaceOnUse">
                        <path d="M 0 10 L 10 0 L 20 10 L 10 20 Z" fill="none" stroke="currentColor" stroke-width="0.5" />
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#islamic-geom)" />
            </svg>
        </div>

        <div class="relative mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl">
                @if($activeWave)
                    <div class="inline-flex items-center gap-2 rounded-full bg-accent/20 border border-accent/40 px-3.5 py-1 text-xs font-bold text-accent mb-6">
                        <span class="flex size-2 rounded-full bg-accent animate-pulse"></span>
                        <span>Pendaftaran {{ $activeWave->name }} Telah Dibuka</span>
                    </div>
                @else
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1 text-xs font-semibold text-white/80 mb-6">
                        <span>Penerimaan Peserta Didik Baru 2026/2027</span>
                    </div>
                @endif

                <h1 class="text-3xl font-extrabold sm:text-4xl md:text-5xl leading-tight tracking-tight text-white mb-6">
                    Membina Generasi Qur'ani, Cerdas, dan Berakhlak Mulia
                </h1>

                <p class="text-base sm:text-lg text-white/90 leading-relaxed mb-8 max-w-2xl font-normal">
                    {{ $school->welcome_message ? Str::limit($school->welcome_message, 160) : 'Lembaga pendidikan Islam modern terakreditasi unggul yang memadukan kurikulum keagamaan, tahfidzul Qur\'an, dan sains teknologi modern.' }}
                </p>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <a href="{{ route('ppdb.register') }}" class="btn-accent btn-lg text-center shadow-lg">
                        <span>Daftar PPDB Sekarang</span>
                        <x-icon name="arrow-right" class="size-5" />
                    </a>
                    <a href="{{ route('ppdb.info') }}" class="btn border-2 border-white/40 text-white hover:bg-white/10 btn-lg text-center font-bold">
                        <span>Info & Alur PPDB</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. STATISTIK SECTION -->
    <section class="bg-secondary py-10 md:py-14 border-b border-primary/10">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
                <!-- Siswa Aktif -->
                <div class="card border-primary/10 bg-white">
                    <div class="flex items-center gap-3">
                        <div class="flex size-12 items-center justify-center rounded-xl bg-secondary text-primary">
                            <x-icon name="users" class="size-6" />
                        </div>
                        <div>
                            <span class="block text-2xl sm:text-3xl font-extrabold text-primary tabular-nums">
                                {{ number_format($stats['students'], 0, ',', '.') }}
                            </span>
                            <span class="text-xs sm:text-sm font-medium text-muted">Santri / Siswa Aktif</span>
                        </div>
                    </div>
                </div>

                <!-- Guru -->
                <div class="card border-primary/10 bg-white">
                    <div class="flex items-center gap-3">
                        <div class="flex size-12 items-center justify-center rounded-xl bg-secondary text-primary">
                            <x-icon name="academic-cap" class="size-6" />
                        </div>
                        <div>
                            <span class="block text-2xl sm:text-3xl font-extrabold text-primary tabular-nums">
                                {{ number_format($stats['teachers'], 0, ',', '.') }}
                            </span>
                            <span class="text-xs sm:text-sm font-medium text-muted">Tenaga Pendidik</span>
                        </div>
                    </div>
                </div>

                <!-- Rombel -->
                <div class="card border-primary/10 bg-white">
                    <div class="flex items-center gap-3">
                        <div class="flex size-12 items-center justify-center rounded-xl bg-secondary text-primary">
                            <x-icon name="building-library" class="size-6" />
                        </div>
                        <div>
                            <span class="block text-2xl sm:text-3xl font-extrabold text-primary tabular-nums">
                                {{ $stats['classrooms'] }}
                            </span>
                            <span class="text-xs sm:text-sm font-medium text-muted">Rombongan Belajar</span>
                        </div>
                    </div>
                </div>

                <!-- Pendaftar PPDB -->
                <div class="card border-primary/10 bg-white">
                    <div class="flex items-center gap-3">
                        <div class="flex size-12 items-center justify-center rounded-xl bg-secondary text-primary">
                            <x-icon name="document-check" class="size-6" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="block text-2xl sm:text-3xl font-extrabold text-primary tabular-nums">
                                    {{ $stats['ppdb_applicants'] }}
                                </span>
                                <span class="badge badge-success text-[10px]">Akreditasi {{ $stats['accreditation'] }}</span>
                            </div>
                            <span class="text-xs sm:text-sm font-medium text-muted">Pendaftar PPDB</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. SAMBUTAN KEPALA MADRASAH -->
    <section class="bg-surface py-14 md:py-20">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-[1fr_2fr] gap-8 md:gap-12 items-center">
                <!-- Foto Kepala Madrasah -->
                <div class="text-center md:text-left">
                    <div class="relative inline-block">
                        @if($school->headmaster_photo && file_exists(public_path('storage/' . $school->headmaster_photo)))
                            <img src="{{ asset('storage/' . $school->headmaster_photo) }}" alt="{{ $school->headmaster_name }}" class="w-64 h-80 object-cover rounded-2xl shadow-card mx-auto border border-line">
                        @else
                            <div class="w-64 h-80 rounded-2xl bg-secondary border border-primary/20 flex flex-col items-center justify-center p-6 mx-auto shadow-card text-primary">
                                <div class="size-24 rounded-full bg-primary/10 flex items-center justify-center mb-4">
                                    <x-icon name="user" class="size-12 text-primary" />
                                </div>
                                <span class="font-bold text-center text-ink text-sm">{{ $school->headmaster_name }}</span>
                                <span class="text-xs text-muted text-center mt-1">Kepala Madrasah</span>
                            </div>
                        @endif
                        <div class="mt-3 text-center">
                            <h4 class="font-bold text-base text-ink">{{ $school->headmaster_name }}</h4>
                            <p class="text-xs text-muted font-medium">Kepala Madrasah Tsanawiyah</p>
                        </div>
                    </div>
                </div>

                <!-- Teks Sambutan -->
                <div>
                    <span class="badge badge-success mb-3">Sambutan Kepala Madrasah</span>
                    <h2 class="text-xl sm:text-2xl md:text-3xl font-extrabold text-ink mb-4 leading-snug">
                        Assalamu'alaikum Warahmatullahi Wabarakatuh
                    </h2>
                    <div class="text-base text-ink/80 leading-relaxed space-y-4 font-normal">
                        <p>
                            Segala puji bagi Allah Subhanahu wa Ta'ala atas limpahan nikmat, iman, dan kesempatan berharga untuk terus berkhidmah dalam mencerdaskan tunas-tunas bangsa di madrasah tercinta ini.
                        </p>
                        <p class="leading-7">
                            {{ $school->welcome_message }}
                        </p>
                    </div>
                    <div class="mt-6">
                        <a href="{{ route('profile.school') }}" class="btn-outline">
                            <span>Baca Profil Lengkap</span>
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. ALUR PPDB -->
    <section class="bg-secondary py-14 md:py-20 border-y border-primary/10">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <span class="badge badge-success mb-2">Penerimaan Siswa Baru</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-ink">
                    Alur Pendaftaran PPDB Online
                </h2>
                <p class="text-sm text-muted mt-2">
                    Proses pendaftaran santri baru dilakukan secara transparan dan mudah melalui langkah-langkah berikut:
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <!-- Step 1 -->
                <div class="card relative flex flex-col items-center text-center p-6 bg-white">
                    <div class="size-12 rounded-full bg-primary text-white font-extrabold flex items-center justify-center text-lg mb-4 shadow-sm">
                        1
                    </div>
                    <h3 class="font-bold text-base text-ink mb-2">Isi Formulir</h3>
                    <p class="text-xs text-muted leading-relaxed">
                        Lengkapi biodata calon santri, data orang tua, dan pilih jalur pendaftaran secara online.
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="card relative flex flex-col items-center text-center p-6 bg-white">
                    <div class="size-12 rounded-full bg-primary text-white font-extrabold flex items-center justify-center text-lg mb-4 shadow-sm">
                        2
                    </div>
                    <h3 class="font-bold text-base text-ink mb-2">Unggah Dokumen</h3>
                    <p class="text-xs text-muted leading-relaxed">
                        Unggah scan berkas persyaratan seperti KK, Akta Lahir, Ijazah/SKL, dan Rapor di dashboard.
                    </p>
                </div>

                <!-- Step 3 -->
                <div class="card relative flex flex-col items-center text-center p-6 bg-white">
                    <div class="size-12 rounded-full bg-primary text-white font-extrabold flex items-center justify-center text-lg mb-4 shadow-sm">
                        3
                    </div>
                    <h3 class="font-bold text-base text-ink mb-2">Verifikasi Berkas</h3>
                    <p class="text-xs text-muted leading-relaxed">
                        Tim verifikator memeriksa keabsahan dokumen berkas yang dikirimkan oleh calon santri.
                    </p>
                </div>

                <!-- Step 4 -->
                <div class="card relative flex flex-col items-center text-center p-6 bg-white">
                    <div class="size-12 rounded-full bg-accent text-white font-extrabold flex items-center justify-center text-lg mb-4 shadow-sm">
                        4
                    </div>
                    <h3 class="font-bold text-base text-ink mb-2">Diterima & Aktif</h3>
                    <p class="text-xs text-muted leading-relaxed">
                        Pengumuman kelulusan terbit. Siswa yang diterima langsung memperoleh NIS dan penempatan kelas.
                    </p>
                </div>
            </div>

            <div class="mt-10 text-center">
                <a href="{{ route('ppdb.info') }}" class="btn-primary">
                    <span>Lihat Jadwal Gelombang & Kuota Lengkap</span>
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>
        </div>
    </section>

    <!-- 5. BERITA & PENGUMUMAN TERBARU -->
    <section class="bg-surface py-14 md:py-20">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-10">
                <div>
                    <span class="badge badge-success mb-2">Kabar Madrasah</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-ink">
                        Berita & Pengumuman Terbaru
                    </h2>
                </div>
                <a href="{{ route('news.index') }}" class="btn-outline self-start sm:self-auto text-xs">
                    <span>Lihat Semua Berita</span>
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>

            @if($latestNews->isEmpty())
                <x-empty-state
                    icon="newspaper"
                    title="Belum Ada Berita"
                    description="Informasi dan pengumuman madrasah akan dipublikasikan di halaman ini."
                />
            @else
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($latestNews as $news)
                        <article class="card flex flex-col justify-between overflow-hidden p-0 hover:shadow-lg transition">
                            <!-- Image Cover -->
                            <a href="{{ route('news.detail', $news->slug) }}" class="block aspect-video w-full bg-slate-100 overflow-hidden relative">
                                @if($news->image && file_exists(public_path('storage/' . $news->image)))
                                    <img src="{{ asset('storage/' . $news->image) }}" alt="{{ $news->title }}" class="w-full h-full object-cover hover:scale-105 transition duration-300" loading="lazy">
                                @else
                                    <div class="w-full h-full flex items-center justify-center bg-secondary text-primary">
                                        <x-icon name="photo" class="size-10 text-primary/40" />
                                    </div>
                                @endif

                                @if($news->is_important)
                                    <div class="absolute top-3 left-3">
                                        <span class="badge badge-gold">Penting</span>
                                    </div>
                                @endif
                            </a>

                            <div class="p-5 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center gap-2 mb-2 text-xs text-muted">
                                        <span class="badge badge-info">{{ $news->category->label() }}</span>
                                        <span>&bull;</span>
                                        <time datetime="{{ $news->published_at }}">{{ $news->published_at?->format('d M Y') }}</time>
                                    </div>
                                    <h3 class="font-bold text-base text-ink line-clamp-2 hover:text-primary transition">
                                        <a href="{{ route('news.detail', $news->slug) }}">
                                            {{ $news->title }}
                                        </a>
                                    </h3>
                                    <p class="mt-2 text-xs text-muted leading-relaxed line-clamp-3">
                                        {{ $news->excerpt }}
                                    </p>
                                </div>

                                <div class="mt-4 pt-3 border-t border-line">
                                    <a href="{{ route('news.detail', $news->slug) }}" class="inline-flex items-center gap-1 text-xs font-bold text-primary hover:text-primary-dark transition">
                                        <span>Selengkapnya</span>
                                        <x-icon name="arrow-right" class="size-3.5" />
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- 6. GALERI KEGIATAN -->
    <section class="bg-secondary py-14 md:py-20 border-y border-primary/10">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="badge badge-success mb-2">Dokumentasi</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-ink">
                    Galeri Aktivitas Santri
                </h2>
                <p class="text-sm text-muted mt-2">
                    Potret dinamika pembelajaran, tahfidz, riset sains, dan kreasi santri madrasah.
                </p>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @forelse($gallery as $item)
                    <div class="group relative aspect-square rounded-2xl overflow-hidden bg-white border border-line shadow-card">
                        @if($item->image && file_exists(public_path('storage/' . $item->image)))
                            <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" loading="lazy">
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center p-4 bg-secondary text-center">
                                <x-icon name="photo" class="size-8 text-primary/50 mb-2" />
                                <span class="text-xs font-semibold text-ink line-clamp-2">{{ $item->title }}</span>
                            </div>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-ink/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition flex items-end p-3">
                            <span class="text-xs text-white font-medium line-clamp-2">{{ $item->title }}</span>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full">
                        <x-empty-state icon="photo" title="Belum Ada Galeri Foto" description="Foto-foto kegiatan madrasah akan diperbarui secara berkala." />
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- 7. KONTAK & LOKASI -->
    <section class="bg-surface py-14 md:py-20">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl mx-auto text-center mb-10">
                <span class="badge badge-success mb-2">Hubungi Kami</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-ink">
                    Informasi & Layanan Madrasah
                </h2>
                <p class="text-sm text-muted mt-2">
                    Kunjungi kampus madrasah atau hubungi bagian tata usaha untuk informasi lebih lanjut.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Alamat -->
                <div class="card text-center p-6">
                    <div class="size-12 rounded-2xl bg-secondary text-primary mx-auto flex items-center justify-center mb-4">
                        <x-icon name="map-pin" class="size-6" />
                    </div>
                    <h4 class="font-bold text-base text-ink mb-1">Alamat Kampus</h4>
                    <p class="text-xs text-muted leading-relaxed">{{ $school->address }}</p>
                </div>

                <!-- Telepon & Email -->
                <div class="card text-center p-6">
                    <div class="size-12 rounded-2xl bg-secondary text-primary mx-auto flex items-center justify-center mb-4">
                        <x-icon name="phone" class="size-6" />
                    </div>
                    <h4 class="font-bold text-base text-ink mb-1">Telepon & Email</h4>
                    <p class="text-xs text-muted">{{ $school->phone }}</p>
                    <p class="text-xs text-muted mt-1">{{ $school->email }}</p>
                </div>

                <!-- Jam Layanan -->
                <div class="card text-center p-6">
                    <div class="size-12 rounded-2xl bg-secondary text-primary mx-auto flex items-center justify-center mb-4">
                        <x-icon name="clock" class="size-6" />
                    </div>
                    <h4 class="font-bold text-base text-ink mb-1">Jam Operasional TU</h4>
                    <p class="text-xs text-muted leading-relaxed">{{ $school->service_hours }}</p>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
