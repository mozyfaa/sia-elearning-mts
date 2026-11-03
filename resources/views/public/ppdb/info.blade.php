<x-layouts.public title="Informasi PPDB Online">
    <!-- Header Banner -->
    <section class="bg-primary text-white py-12 md:py-16">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 text-center">
            <span class="inline-block rounded-full bg-white/10 px-3.5 py-1 text-xs font-semibold text-white/90 mb-3">
                PPDB 2026/2027
            </span>
            <h1 class="text-3xl font-extrabold sm:text-4xl text-white">
                Informasi & Panduan PPDB Online
            </h1>
            <p class="mt-3 max-w-2xl mx-auto text-sm sm:text-base text-white/80">
                Penerimaan Peserta Didik Baru {{ $school->name }} dengan sistem terpadu, transparan, dan akuntabel.
            </p>
        </div>
    </section>

    <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 py-10 md:py-14 space-y-12">
        <!-- Status Gelombang Banner -->
        <div class="card {{ $activeWave ? 'bg-secondary border-primary/20' : 'bg-surface' }} p-6 md:p-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <div>
                    @if($activeWave)
                        <span class="badge badge-success mb-2">Pendaftaran Dibuka</span>
                        <h2 class="text-xl md:text-2xl font-bold text-ink">
                            {{ $activeWave->name }} Sedang Berlangsung
                        </h2>
                        <p class="text-sm text-muted mt-1">
                            Periode: <strong>{{ $activeWave->start_date->format('d M Y') }}</strong> s/d <strong>{{ $activeWave->end_date->format('d M Y') }}</strong>
                        </p>
                    @else
                        <span class="badge badge-warning mb-2">Pendaftaran Ditutup / Belum Dibuka</span>
                        <h2 class="text-xl md:text-2xl font-bold text-ink">
                            Tidak Ada Gelombang Aktif Saat Ini
                        </h2>
                        <p class="text-sm text-muted mt-1">
                            Silakan pantau jadwal gelombang di bawah ini atau hubungi panitia PPDB madrasah.
                        </p>
                    @endif
                </div>

                <div>
                    @if($activeWave)
                        <a href="{{ route('ppdb.register') }}" class="btn-accent btn-lg shadow-md text-center block">
                            <span>Daftar Sekarang Online</span>
                            <x-icon name="arrow-right" class="size-5" />
                        </a>
                    @else
                        <button type="button" disabled class="btn-ghost bg-slate-200 text-slate-500 cursor-not-allowed py-3 px-6 rounded-lg text-sm font-semibold">
                            Pendaftaran Belum Dibuka
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <!-- 1. JADWAL GELOMBANG -->
        <section>
            <div class="flex items-center gap-3 mb-6">
                <div class="size-10 rounded-xl bg-secondary text-primary flex items-center justify-center">
                    <x-icon name="calendar" class="size-5" />
                </div>
                <div>
                    <h2 class="text-xl font-bold text-ink">Jadwal Gelombang Pendaftaran</h2>
                    <p class="text-xs text-muted">Rentang waktu dan status pelaksanaan tiap gelombang</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($waves as $wave)
                    @php
                        $today = \Carbon\Carbon::today();
                        if ($wave->is_active && $today->betweenIncluded($wave->start_date, $wave->end_date)) {
                            $statusWave = 'active';
                        } elseif ($today->lt($wave->start_date)) {
                            $statusWave = 'upcoming';
                        } else {
                            $statusWave = 'closed';
                        }
                    @endphp
                    <div class="card p-6 flex flex-col justify-between {{ $statusWave === 'active' ? 'border-2 border-primary bg-secondary/30' : '' }}">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="font-extrabold text-lg text-ink">{{ $wave->name }}</h3>
                                <x-status-badge :status="$statusWave" type="wave" />
                            </div>

                            <div class="space-y-2 text-xs text-muted">
                                <div class="flex items-center justify-between py-1 border-b border-line">
                                    <span>Mulai:</span>
                                    <strong class="text-ink">{{ $wave->start_date->format('d M Y') }}</strong>
                                </div>
                                <div class="flex items-center justify-between py-1 border-b border-line">
                                    <span>Berakhir:</span>
                                    <strong class="text-ink">{{ $wave->end_date->format('d M Y') }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6">
                            @if($statusWave === 'active')
                                <a href="{{ route('ppdb.register') }}" class="btn-primary w-full text-xs">
                                    <span>Pilih Gelombang Ini</span>
                                </a>
                            @else
                                <span class="block text-center text-xs text-muted py-2 font-medium">
                                    {{ $statusWave === 'upcoming' ? 'Segera Dibuka' : 'Gelombang Berakhir' }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 2. JALUR & KUOTA PENDAFTARAN -->
        <section>
            <div class="flex items-center gap-3 mb-6">
                <div class="size-10 rounded-xl bg-secondary text-primary flex items-center justify-center">
                    <x-icon name="folder" class="size-5" />
                </div>
                <div>
                    <h2 class="text-xl font-bold text-ink">Jalur Pendaftaran & Kuota</h2>
                    <p class="text-xs text-muted">Pilihan jalur masuk dan ketersediaan kuota santri</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($tracks as $track)
                    <div class="card p-6 bg-white">
                        <div class="flex items-center justify-between mb-3">
                            <span class="badge badge-info">{{ $track->code }}</span>
                            @if($track->requires_kip)
                                <span class="badge badge-warning text-[10px]">Wajib KIP</span>
                            @endif
                        </div>

                        <h3 class="font-bold text-lg text-ink mb-2">{{ $track->name }}</h3>
                        <p class="text-xs text-muted leading-relaxed mb-4">
                            @if($track->code === 'REG')
                                Jalur umum untuk seluruh calon santri dengan syarat kelengkapan administrasi dan nilai rapor.
                            @elseif($track->code === 'PRS')
                                Diperuntukkan bagi santri berprestasi akademik (peringkat kelas/olimpiade) maupun tahfidz Qur'an.
                            @elseif($track->code === 'AFR')
                                Jalur khusus keluarga pra-sejahtera pemegang KIP / PKH / KPS resmi dari pemerintah.
                            @endif
                        </p>

                        <!-- Kuota per gelombang -->
                        <div class="border-t border-line pt-3 text-xs">
                            <span class="font-semibold text-ink block mb-2">Kuota Penerimaan:</span>
                            <div class="space-y-1">
                                @foreach($track->quotas as $quota)
                                    <div class="flex items-center justify-between text-muted">
                                        <span>{{ $quota->wave->name }}:</span>
                                        <strong class="text-primary tabular-nums">{{ $quota->quota }} Kursi</strong>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 3. SYARAT & ALUR PENDAFTARAN -->
        <section class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Syarat -->
            <div class="card p-6 md:p-8 bg-white">
                <div class="flex items-center gap-3 mb-4">
                    <div class="size-10 rounded-xl bg-secondary text-primary flex items-center justify-center">
                        <x-icon name="document-text" class="size-5" />
                    </div>
                    <h3 class="font-bold text-lg text-ink">Persyaratan Berkas</h3>
                </div>
                <div class="text-sm text-ink/80 leading-relaxed space-y-2 whitespace-pre-line">
                    {{ $school->ppdb_requirements }}
                </div>
            </div>

            <!-- Alur -->
            <div class="card p-6 md:p-8 bg-white">
                <div class="flex items-center gap-3 mb-4">
                    <div class="size-10 rounded-xl bg-secondary text-primary flex items-center justify-center">
                        <x-icon name="arrow-path" class="size-5" />
                    </div>
                    <h3 class="font-bold text-lg text-ink">Petunjuk Alur</h3>
                </div>
                <div class="text-sm text-ink/80 leading-relaxed space-y-2 whitespace-pre-line">
                    {{ $school->ppdb_flow }}
                </div>
            </div>
        </section>
    </div>

    <!-- Mobile Sticky CTA at Bottom -->
    @if($activeWave)
        <div class="lg:hidden fixed inset-x-0 bottom-0 z-40 bg-white p-3 border-t border-line shadow-xl flex items-center justify-between gap-3">
            <div>
                <span class="block text-[11px] text-muted">{{ $activeWave->name }} Aktif</span>
                <span class="block text-xs font-bold text-primary">Daftar Sekarang</span>
            </div>
            <a href="{{ route('ppdb.register') }}" class="btn-accent py-2.5 px-6 text-sm font-bold shadow-md">
                Formulir Pendaftaran
            </a>
        </div>
    @endif
</x-layouts.public>
