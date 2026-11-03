<x-layouts.dashboard title="Dashboard Siswa">
    <x-page-header
        title="Dashboard Santri"
        :breadcrumbs="['Dashboard' => null]"
    />

    <!-- Sapaan Islami -->
    <div class="card-highlight p-6 mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <span class="badge badge-success mb-2">Portal Siswa & Santri</span>
            <h2 class="text-xl md:text-2xl font-bold text-ink">
                Assalamu'alaikum, {{ $user->name }}
            </h2>
            <p class="text-xs sm:text-sm text-muted mt-1">
                @if($isActiveStudent)
                    NIS: <strong class="text-ink">{{ $student->nis }}</strong> &bull; Kelas: <strong class="text-ink">{{ $student->classroom->name }}</strong>
                @elseif($registration)
                    No. Pendaftaran: <strong class="text-ink">{{ $registration->registration_number }}</strong> &bull; Jalur: <strong class="text-ink">{{ $registration->track->name }}</strong>
                @else
                    Selamat datang di portal akademik MTs SA Raudhotut Tholibin Kembaran.
                @endif
            </p>
        </div>
        <div>
            @if($isActiveStudent)
                <a href="{{ route('siswa.spp.index') }}" class="btn-primary">
                    <x-icon name="banknote" class="size-4" />
                    <span>Lihat Tagihan SPP</span>
                </a>
            @else
                <a href="{{ route('siswa.ppdb.index') }}" class="btn-accent">
                    <x-icon name="document-text" class="size-4" />
                    <span>Status PPDB & Berkas</span>
                </a>
            @endif
        </div>
    </div>

    @if($isActiveStudent)
        <!-- STATS UNTUK SISWA AKTIF -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
            <!-- Tagihan Bulan Ini -->
            <div class="card p-6">
                <span class="text-xs font-medium text-muted block mb-1">Tagihan Bulan Ini ({{ now()->isoFormat('MMMM Y') }})</span>
                @if($billThisMonth)
                    <h3 class="text-2xl font-extrabold text-ink tabular-nums mt-1">
                        Rp {{ number_format($billThisMonth->amount, 0, ',', '.') }}
                    </h3>
                    <div class="mt-3">
                        <x-status-badge :status="$billThisMonth->computed_status" type="spp" />
                    </div>
                @else
                    <h3 class="text-xl font-bold text-muted mt-1">Belum Terbit</h3>
                    <p class="text-xs text-muted mt-2">Tagihan bulan ini belum dibuat.</p>
                @endif
            </div>

            <!-- Total Tunggakan -->
            <div class="card p-6 {{ $totalArrears > 0 ? 'bg-danger-soft/40 border-danger/30' : '' }}">
                <span class="text-xs font-medium text-muted block mb-1">Total Tunggakan SPP</span>
                <h3 class="text-2xl font-extrabold {{ $totalArrears > 0 ? 'text-danger' : 'text-primary' }} tabular-nums mt-1">
                    Rp {{ number_format($totalArrears, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-muted mt-2">
                    {{ $totalArrears > 0 ? 'Kewajiban melewati jatuh tempo' : 'Alhamdulillah tidak ada tunggakan' }}
                </p>
            </div>

            <!-- Pembayaran Terakhir -->
            <div class="card p-6">
                <span class="text-xs font-medium text-muted block mb-1">Pembayaran Terakhir</span>
                @if($lastPayment)
                    <h3 class="text-2xl font-extrabold text-primary tabular-nums mt-1">
                        Rp {{ number_format($lastPayment->total_amount, 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-muted mt-2">
                        {{ $lastPayment->paid_at->format('d M Y') }} &bull; {{ $lastPayment->method->label() }}
                    </p>
                @else
                    <h3 class="text-xl font-bold text-muted mt-1">-</h3>
                    <p class="text-xs text-muted mt-2">Belum ada catatan pembayaran</p>
                @endif
            </div>
        </div>
    @elseif($registration)
        <!-- STATUS PENDAFTARAN UNTUK CALON SISWA -->
        <div class="card p-6 border-primary/20">
            <div class="flex items-start justify-between gap-4 mb-4">
                <div>
                    <span class="text-xs text-muted block mb-1">Status Seleksi PPDB</span>
                    <div class="flex items-center gap-3">
                        <x-status-badge :status="$registration->status" type="ppdb" class="text-sm px-3 py-1" />
                        <span class="text-xs text-muted">No: <strong>{{ $registration->registration_number }}</strong></span>
                    </div>
                </div>
                <a href="{{ route('siswa.ppdb.index') }}" class="btn-primary text-xs py-2 px-3">
                    Buka Rincian Berkas
                </a>
            </div>

            <p class="text-sm text-ink leading-relaxed mt-2">
                @if($registration->status === \App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS)
                    Silakan lengkapi berkas persyaratan wajib (Akta Kelahiran, KK, Ijazah/SKL, Foto, dan Rapor) untuk melanjutkan ke tahap verifikasi panitia.
                @elseif($registration->status === \App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION)
                    Berkas pendaftaran Anda telah berhasil dikirimkan. Tim panitia PPDB madrasah sedang memeriksa keabsahan dokumen berkas Anda.
                @elseif($registration->status === \App\Enums\PpdbRegistrationStatus::REVISION)
                    Terdapat berkas yang memerlukan perbaikan. Silakan periksa catatan panitia dan unggah ulang berkas yang diminta.
                @elseif($registration->status === \App\Enums\PpdbRegistrationStatus::ACCEPTED)
                    Selamat! Anda telah resmi diterima sebagai santri baru MTs SA Raudhotut Tholibin Kembaran.
                @elseif($registration->status === \App\Enums\PpdbRegistrationStatus::REJECTED)
                    Mohon maaf, pendaftaran Anda belum memenuhi kriteria penerimaan tahun ajaran ini.
                @endif
            </p>
        </div>
    @endif
</x-layouts.dashboard>
