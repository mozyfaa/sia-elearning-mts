<x-layouts.public title="Profil Madrasah">
    <!-- Header Banner -->
    <section class="bg-primary text-white py-12 md:py-16">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 text-center">
            <span class="inline-block rounded-full bg-white/10 px-3.5 py-1 text-xs font-semibold text-white/90 mb-3">
                Tentang Kami
            </span>
            <h1 class="text-3xl font-extrabold sm:text-4xl text-white">
                Profil {{ $school->name }}
            </h1>
            <p class="mt-3 max-w-2xl mx-auto text-sm sm:text-base text-white/80">
                Mengenal sejarah perjuangan, visi misi luhur, dan jajaran dewan asatidz pembina santri.
            </p>
        </div>
    </section>

    <!-- Nav Tab / Anchor -->
    <div class="sticky top-16 z-30 bg-white border-b border-line shadow-xs">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-6 overflow-x-auto py-3 text-sm font-semibold">
                <a href="#identitas" class="text-muted hover:text-primary whitespace-nowrap transition">Identitas Resmi</a>
                <a href="#sejarah" class="text-muted hover:text-primary whitespace-nowrap transition">Sejarah</a>
                <a href="#visi-misi" class="text-muted hover:text-primary whitespace-nowrap transition">Visi & Misi</a>
                <a href="#struktur" class="text-muted hover:text-primary whitespace-nowrap transition">Struktur Organisasi</a>
                <a href="#dewan-guru" class="text-muted hover:text-primary whitespace-nowrap transition">Dewan Guru</a>
            </div>
        </div>
    </div>

    <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 py-12 md:py-16 space-y-16">
        <!-- 1. PROFIL SINGKAT & IDENTITAS RESMI -->
        <section id="identitas" class="scroll-mt-32">
            <div class="card p-6 md:p-8 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-line pb-4">
                    <div class="flex items-center gap-3">
                        <div class="size-11 rounded-xl bg-secondary text-primary flex items-center justify-center shrink-0">
                            <x-icon name="building-library" class="size-6" />
                        </div>
                        <div>
                            <h2 class="text-xl md:text-2xl font-bold text-ink">Profil Singkat & Identitas Resmi</h2>
                            <p class="text-xs text-muted">Legalitas dan data pokok lembaga Kementerian Agama</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="badge badge-success text-xs">
                            <x-icon name="check-badge" class="size-3.5 inline mr-1" />
                            Terakreditasi {{ $school->accreditation ?? 'B' }}
                        </span>
                        <span class="badge badge-info text-xs">{{ $school->school_status ?? 'Swasta' }}</span>
                    </div>
                </div>

                @if($school->short_description)
                    <div class="p-4 rounded-xl bg-surface border border-line text-sm text-ink/85 leading-relaxed">
                        <p>{{ $school->short_description }}</p>
                    </div>
                @endif

                <!-- Tabel / Grid Rincian Identitas -->
                <div class="overflow-hidden rounded-xl border border-line bg-white shadow-xs">
                    <div class="divide-y divide-line text-sm">
                        <div class="grid grid-cols-1 sm:grid-cols-3 p-3.5 sm:px-6 hover:bg-surface/50 transition">
                            <span class="font-semibold text-muted text-xs sm:text-sm">Nama Madrasah (Navbar/Umum)</span>
                            <span class="sm:col-span-2 font-bold text-primary">{{ $school->name }}</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 p-3.5 sm:px-6 hover:bg-surface/50 transition">
                            <span class="font-semibold text-muted text-xs sm:text-sm">Nama Resmi Madrasah</span>
                            <span class="sm:col-span-2 font-bold text-ink">{{ $school->official_name ?? 'MTsS SA Raudhotut Tholibin Kembaran' }}</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 p-3.5 sm:px-6 hover:bg-surface/50 transition">
                            <span class="font-semibold text-muted text-xs sm:text-sm">Nomor Pokok Sekolah Nasional (NPSN)</span>
                            <span class="sm:col-span-2 font-mono font-bold text-ink tracking-wider">{{ $school->npsn ?? '20363426' }}</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 p-3.5 sm:px-6 hover:bg-surface/50 transition">
                            <span class="font-semibold text-muted text-xs sm:text-sm">Status Sekolah / Lembaga</span>
                            <span class="sm:col-span-2 text-ink font-medium">{{ $school->school_status ?? 'Swasta' }}</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 p-3.5 sm:px-6 hover:bg-surface/50 transition">
                            <span class="font-semibold text-muted text-xs sm:text-sm">Peringkat & SK Akreditasi</span>
                            <span class="sm:col-span-2 text-ink font-medium">
                                <strong class="text-primary">Akreditasi {{ $school->accreditation ?? 'B' }}</strong>
                                <span class="text-xs text-muted block sm:inline sm:ml-2">
                                    (Berdasarkan SK Akreditasi No. {{ $school->accreditation_sk ?? '137/BAP-SM/X/2014' }})
                                </span>
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 p-3.5 sm:px-6 hover:bg-surface/50 transition">
                            <span class="font-semibold text-muted text-xs sm:text-sm">Tanggal Pendirian</span>
                            <span class="sm:col-span-2 text-ink font-medium">
                                {{ $school->founded_date ? $school->founded_date->translatedFormat('d F Y') : '20 Oktober 2010' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 p-3.5 sm:px-6 hover:bg-surface/50 transition">
                            <span class="font-semibold text-muted text-xs sm:text-sm">Alamat Lengkap</span>
                            <span class="sm:col-span-2 text-ink font-medium leading-relaxed">{{ $school->address }}</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 p-3.5 sm:px-6 hover:bg-surface/50 transition">
                            <span class="font-semibold text-muted text-xs sm:text-sm">Desa / Kecamatan / Kabupaten</span>
                            <span class="sm:col-span-2 text-ink font-medium">Desa Dukuhwaluh, Kecamatan Kembaran, Kabupaten Banyumas, Jawa Tengah</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 p-3.5 sm:px-6 hover:bg-surface/50 transition">
                            <span class="font-semibold text-muted text-xs sm:text-sm">Kepala Madrasah</span>
                            <span class="sm:col-span-2 text-ink font-bold">{{ $school->headmaster_name }}</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 p-3.5 sm:px-6 hover:bg-surface/50 transition">
                            <span class="font-semibold text-muted text-xs sm:text-sm">Kontak & Email</span>
                            <span class="sm:col-span-2 text-ink font-medium">
                                Telp: {{ $school->phone }} &bull; Email: <a href="mailto:{{ $school->email }}" class="text-primary hover:underline">{{ $school->email }}</a>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. SEJARAH -->
        <section id="sejarah" class="scroll-mt-32">
            <div class="card p-6 md:p-8">
                <div class="flex items-center gap-3 mb-4">
                    <div class="size-10 rounded-xl bg-secondary text-primary flex items-center justify-center">
                        <x-icon name="book-open" class="size-5" />
                    </div>
                    <div>
                        <h2 class="text-xl md:text-2xl font-bold text-ink">Sejarah Singkat Madrasah</h2>
                        <span class="text-xs text-muted">Awal mula berdirinya {{ $school->name }}</span>
                    </div>
                </div>

                <div class="prose max-w-none text-ink/80 text-base leading-relaxed space-y-4">
                    {!! nl2br(e($school->history)) !!}
                </div>
            </div>
        </section>

        <!-- 2. VISI & MISI -->
        <section id="visi-misi" class="scroll-mt-32">
            <div class="card-highlight p-6 md:p-8">
                <div class="text-center max-w-2xl mx-auto mb-8">
                    <span class="badge badge-success mb-2">Visi & Misi</span>
                    <h2 class="text-xl md:text-2xl font-extrabold text-ink">Landasan Arah & Cita-Cita</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Visi -->
                    <div class="card bg-white p-6 border-primary/20">
                        <div class="size-10 rounded-xl bg-secondary text-primary flex items-center justify-center mb-4">
                            <x-icon name="eye" class="size-5" />
                        </div>
                        <h3 class="text-lg font-bold text-ink mb-3">Visi Madrasah</h3>
                        <p class="text-base text-ink font-medium leading-relaxed italic">
                            "{{ $school->vision }}"
                        </p>
                    </div>

                    <!-- Misi -->
                    <div class="card bg-white p-6 border-primary/20">
                        <div class="size-10 rounded-xl bg-secondary text-primary flex items-center justify-center mb-4">
                            <x-icon name="document-check" class="size-5" />
                        </div>
                        <h3 class="text-lg font-bold text-ink mb-3">Misi Madrasah</h3>
                        <div class="text-sm text-ink/85 leading-relaxed space-y-2 whitespace-pre-line">
                            {{ $school->mission }}
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. STRUKTUR ORGANISASI -->
        <section id="struktur" class="scroll-mt-32">
            <div class="card p-6 md:p-8 text-center">
                <div class="mb-6">
                    <h2 class="text-xl md:text-2xl font-bold text-ink">Bagan Struktur Organisasi</h2>
                    <p class="text-xs text-muted mt-1">Struktur pimpinan dan tata kelola manajemen madrasah</p>
                </div>

                @if($school->org_structure_image && file_exists(public_path('storage/' . $school->org_structure_image)))
                    <div class="overflow-hidden rounded-xl border border-line">
                        <img src="{{ asset('storage/' . $school->org_structure_image) }}" alt="Struktur Organisasi" class="w-full h-auto object-contain mx-auto">
                    </div>
                @else
                    <div class="py-12 bg-surface rounded-xl border border-dashed border-line">
                        <div class="max-w-md mx-auto space-y-4">
                            <div class="card bg-white p-4 max-w-xs mx-auto border-primary">
                                <span class="font-bold text-ink text-sm block">{{ $school->headmaster_name }}</span>
                                <span class="text-xs text-muted">Kepala Madrasah</span>
                            </div>
                            <div class="w-0.5 h-6 bg-primary mx-auto"></div>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="card bg-white p-3">
                                    <span class="font-semibold text-ink text-xs block">Ustadz Ahmad Fauzi, S.Pd.</span>
                                    <span class="text-[11px] text-muted">Waka Kurikulum</span>
                                </div>
                                <div class="card bg-white p-3">
                                    <span class="font-semibold text-ink text-xs block">{{ $school->treasurer_name }}</span>
                                    <span class="text-[11px] text-muted">Bendahara Madrasah</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <!-- 4. DEWAN GURU -->
        <section id="dewan-guru" class="scroll-mt-32">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="badge badge-success mb-2">Pendidik Berkompeten</span>
                <h2 class="text-2xl md:text-3xl font-extrabold text-ink">
                    Dewan Guru & Asatidz
                </h2>
                <p class="text-sm text-muted mt-2">
                    Guru profesional yang berdedikasi mengajar dengan hati dan keteladanan akhlak.
                </p>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                @forelse($teachers as $teacher)
                    <div class="card text-center p-6 bg-white hover:shadow-md transition">
                        @if($teacher->photo && file_exists(public_path('storage/' . $teacher->photo)))
                            <img src="{{ asset('storage/' . $teacher->photo) }}" alt="{{ $teacher->user->name }}" class="size-24 rounded-full object-cover mx-auto mb-4 border-2 border-primary/20">
                        @else
                            <div class="size-24 rounded-full bg-secondary text-primary mx-auto mb-4 flex items-center justify-center font-bold text-2xl border-2 border-primary/20">
                                {{ substr($teacher->user->name, 0, 2) }}
                            </div>
                        @endif

                        <h3 class="font-bold text-sm sm:text-base text-ink line-clamp-2">
                            {{ $teacher->user->name }}
                        </h3>

                        <p class="text-xs text-primary font-semibold mt-1">
                            {{ $teacher->subject ?? 'Pengajar' }}
                        </p>

                        @if($teacher->position)
                            <span class="badge badge-info text-[10px] mt-2 inline-block">
                                {{ $teacher->position }}
                            </span>
                        @endif
                    </div>
                @empty
                    <div class="col-span-full">
                        <x-empty-state icon="users" title="Data Guru Belum Ditampilkan" description="Informasi profil dewan guru akan segera diperbarui oleh pihak tata usaha." />
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.public>
