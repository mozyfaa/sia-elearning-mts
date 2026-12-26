<x-layouts.dashboard title="Dasbor Siswa">
    <x-page-header
        :title="$isActiveStudent ? 'Dasbor Siswa' : 'Dasbor Pendaftar'"
        :subtitle="'Assalamu\'alaikum, '.$user->name.'.'"
    />
    @if($isActiveStudent)
        <section class="card-highlight mb-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary-dark">Identitas Santri Aktif</p>
                    <h2 class="mt-1 break-words text-xl font-extrabold tracking-tight text-ink sm:text-2xl">{{ $student->full_name }}</h2>
                </div>
                <div class="shrink-0">
                    <x-status-badge :status="$student->status" type="student" class="bg-white ring-1 ring-primary/20" />
                </div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-xl border border-primary/15 bg-white px-3.5 py-2.5">
                    <p class="text-xs text-muted">NIS</p>
                    <p class="mt-0.5 font-mono text-sm font-bold tabular-nums text-ink">{{ $student->nis }}</p>
                </div>
                <div class="rounded-xl border border-primary/15 bg-white px-3.5 py-2.5">
                    <p class="text-xs text-muted">Kelas Saat Ini</p>
                    <p class="mt-0.5 text-sm font-bold text-ink">{{ $student->classroom->name }}</p>
                </div>
                <div class="rounded-xl border border-primary/15 bg-white px-3.5 py-2.5">
                    <p class="text-xs text-muted">Tahun Ajaran Aktif</p>
                    <p class="mt-0.5 text-sm font-bold text-ink">{{ $student->classroom->academicYear->name }}</p>
                </div>
                <div class="rounded-xl border border-primary/15 bg-white px-3.5 py-2.5">
                    <p class="text-xs text-muted">Tahun Masuk</p>
                    <p class="mt-0.5 text-sm font-bold text-ink">{{ $student->entryAcademicYear->name }}</p>
                </div>
            </div>
        </section>
        <div class="grid items-stretch gap-5 lg:grid-cols-3">
            <section class="card flex min-w-0 flex-col justify-between gap-5">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Tagihan Bulan Ini</p>
                            <h2 class="mt-1 text-base font-bold text-ink">SPP {{ today()->locale('id')->translatedFormat('F Y') }}</h2>
                        </div>
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-primary/15 bg-secondary text-primary-dark">
                            <x-icon name="calendar" class="size-5" />
                        </div>
                    </div>
                    @if($billThisMonth)
                        <p class="mt-4 text-2xl font-extrabold tracking-tight tabular-nums text-primary-dark">Rp {{ number_format($billThisMonth->amount,0,',','.') }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <x-status-badge :status="$billThisMonth->computed_status" type="spp" />
                            <span class="text-xs text-muted">Jatuh tempo {{ $billThisMonth->due_date->format('d/m/Y') }}</span>
                        </div>
                    @else
                        <p class="mt-4 rounded-xl border border-line bg-surface px-3.5 py-3 text-sm text-muted">Tagihan belum tersedia</p>
                    @endif
                </div>
                <a class="btn-outline w-full sm:w-auto sm:self-start" href="{{ route('siswa.spp.index') }}">Lihat Tagihan</a>
            </section>
            <x-stat-card class="h-full" icon="clock" :color="$totalArrears > 0 ? 'danger' : 'primary'" :badge="$totalArrears > 0 ? 'Perlu Dilunasi' : 'Lunas'" label="Total Tunggakan" :value="'Rp '.number_format($totalArrears,0,',','.')" description="Seluruh tagihan Anda yang telah lewat jatuh tempo" />
            <section class="card flex min-w-0 flex-col justify-between gap-5">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Bukti Kwitansi</p>
                            <h2 class="mt-1 text-base font-bold text-ink">Pembayaran Terakhir Sah</h2>
                        </div>
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-primary/15 bg-secondary text-primary-dark">
                            <x-icon name="banknote" class="size-5" />
                        </div>
                    </div>
                    @if($lastPayment)
                        <p class="mt-4 text-2xl font-extrabold tracking-tight tabular-nums text-primary-dark">Rp {{ number_format($lastPayment->total_amount,0,',','.') }}</p>
                        <p class="mt-2 break-words font-mono text-xs font-semibold text-ink">{{ $lastPayment->receipt_number }}</p>
                        <p class="help mt-1 text-xs">{{ $lastPayment->paid_at->format('d/m/Y') }} · {{ $lastPayment->method->label() }}</p>
                    @else
                        <p class="mt-4 rounded-xl border border-line bg-surface px-3.5 py-3 text-sm text-muted">Belum ada riwayat pembayaran.</p>
                    @endif
                </div>
                <a class="btn-outline w-full sm:w-auto sm:self-start" href="{{ route('siswa.spp.history') }}">Riwayat Pembayaran</a>
            </section>
        </div>
    @elseif($registration)
        <section class="card-highlight mb-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary-dark">Nomor Registrasi PPDB</p>
                    <h2 class="mt-1 break-words font-mono text-xl font-extrabold tracking-tight text-ink sm:text-2xl">{{ $registration->registration_number }}</h2>
                </div>
                <div class="shrink-0">
                    <x-status-badge :status="$registration->status" class="ring-1 ring-ink/10 shadow-xs" />
                </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <span class="rounded-full border border-primary/15 bg-white px-3 py-1 text-xs font-semibold text-ink">{{ $registration->wave->name }}</span>
                <span class="rounded-full border border-primary/15 bg-white px-3 py-1 text-xs font-semibold text-ink">{{ $registration->track->name }}</span>
                <span class="rounded-full border border-primary/15 bg-white px-3 py-1 text-xs font-semibold text-ink">{{ $registration->academicYear->name }}</span>
            </div>
            <div class="mt-4 rounded-xl border border-primary/15 bg-white px-4 py-3 text-sm leading-relaxed text-ink">
                <p class="mb-1 text-xs font-bold uppercase tracking-wide text-primary-dark">Langkah Berikutnya</p>
                <p>{{ match($registration->status){
                    \App\Enums\PpdbRegistrationStatus::PENDING_DOCUMENTS=>'Lengkapi biodata dan berkas wajib, lalu kirim untuk verifikasi.',
                    \App\Enums\PpdbRegistrationStatus::WAITING_VERIFICATION=>'Berkas sedang diperiksa panitia. Pantau hasilnya di halaman status PPDB.',
                    \App\Enums\PpdbRegistrationStatus::REVISION=>'Perbaiki berkas sesuai catatan panitia, lalu ajukan kembali.',
                    \App\Enums\PpdbRegistrationStatus::ACCEPTED=>'Selamat, pendaftaran Anda diterima. Informasi status akademik tersedia melalui madrasah.',
                    \App\Enums\PpdbRegistrationStatus::REJECTED=>'Pendaftaran Anda belum diterima. Silakan baca catatan panitia pada halaman PPDB.'
                } }}</p>
            </div>
            @if(in_array($registration->status,[\App\Enums\PpdbRegistrationStatus::REVISION,\App\Enums\PpdbRegistrationStatus::REJECTED],true) && $registration->admin_note)
                <div class="mt-4 rounded-xl border p-4 text-sm {{ $registration->status === \App\Enums\PpdbRegistrationStatus::REJECTED ? 'border-danger/25 bg-danger-soft text-danger' : 'border-accent/30 bg-warning-soft text-accent-dark' }}">
                    <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide">
                        <x-icon name="exclamation-triangle" class="size-4 shrink-0" />
                        <span>Catatan Panitia</span>
                    </p>
                    <p class="mt-1.5 whitespace-pre-line break-words leading-relaxed text-ink">{{ $registration->admin_note }}</p>
                </div>
            @endif
            <div class="mt-5">
                <a class="btn-primary w-full sm:w-auto" href="{{ route('siswa.ppdb.index') }}">
                    <span>Buka Status &amp; Berkas PPDB</span>
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>
        </section>
        @php
            $totalDocs = $documentProgress->count();
            $readyDocs = $documentProgress->where('ready', true)->count();
            $approvedDocs = $documentProgress->where('approved', true)->count();
            $readyPercent = $totalDocs > 0 ? min(100, (int) round(($readyDocs / $totalDocs) * 100)) : 0;
            $approvedPercent = $totalDocs > 0 ? min(100, (int) round(($approvedDocs / $totalDocs) * 100)) : 0;
        @endphp
        <section class="card">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
                <div>
                    <h2 class="text-lg font-bold text-ink">Kelengkapan &amp; Verifikasi Berkas</h2>
                    <p class="mt-0.5 text-sm text-muted">{{ $readyDocs }} dari {{ $totalDocs }} berkas wajib siap diajukan · {{ $approvedDocs }} disetujui.</p>
                </div>
                <span class="badge-info tabular-nums">{{ $readyPercent }}% siap</span>
            </div>
            @if($totalDocs > 0)
                <div class="mb-5">
                    <div class="relative h-2.5 w-full overflow-hidden rounded-full bg-surface ring-1 ring-inset ring-line" role="progressbar" aria-label="Progres kesiapan berkas wajib" aria-valuenow="{{ $readyPercent }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="absolute inset-y-0 left-0 rounded-full bg-accent/70 transition-all" style="width: {{ $readyPercent }}%"></div>
                        <div class="absolute inset-y-0 left-0 rounded-full bg-primary transition-all" style="width: {{ $approvedPercent }}%"></div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-4 text-xs text-muted">
                        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-primary" aria-hidden="true"></span>Disetujui ({{ $approvedDocs }}/{{ $totalDocs }})</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-accent/70" aria-hidden="true"></span>Siap diajukan ({{ $readyDocs }}/{{ $totalDocs }})</span>
                    </div>
                </div>
            @endif
            <ul class="divide-y divide-line">
                @foreach($documentProgress as $item)
                    @php
                        $doc = $item['document'];
                        $docStatus = $doc?->status;
                        $docIcon = match ($docStatus) {
                            \App\Enums\PpdbDocumentStatus::APPROVED => 'check-circle',
                            \App\Enums\PpdbDocumentStatus::REJECTED => 'x-circle',
                            \App\Enums\PpdbDocumentStatus::PENDING => 'clock',
                            default => 'arrow-up-tray',
                        };
                        $docIconWrap = match ($docStatus) {
                            \App\Enums\PpdbDocumentStatus::APPROVED => 'bg-secondary text-primary-dark border-primary/15',
                            \App\Enums\PpdbDocumentStatus::REJECTED => 'bg-danger-soft text-danger border-danger/20',
                            \App\Enums\PpdbDocumentStatus::PENDING => 'bg-surface text-muted border-line',
                            default => 'bg-warning-soft text-accent-dark border-accent/25',
                        };
                    @endphp
                    <li class="py-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl border {{ $docIconWrap }}">
                                    <x-icon :name="$docIcon" class="size-4" />
                                </span>
                                <div class="min-w-0">
                                    <span class="block font-semibold text-ink">{{ $item['type']->label() }}</span>
                                    <span class="block text-xs text-muted">{{ $doc ? ($item['approved'] ? 'Telah diverifikasi panitia' : ($item['ready'] ? 'Berkas tersedia · menunggu hasil verifikasi' : 'Perlu unggah ulang sesuai catatan')) : 'Belum diunggah ke sistem' }}</span>
                                </div>
                            </div>
                            @if($doc)<x-status-badge :status="$doc->status" type="document" />@else<span class="badge-warning">Belum diunggah</span>@endif
                        </div>
                        @if($registration->status===\App\Enums\PpdbRegistrationStatus::REVISION && $doc?->status===\App\Enums\PpdbDocumentStatus::REJECTED && $doc->note)
                            <p class="mt-2.5 ml-0 whitespace-pre-line break-words rounded-lg border border-danger/20 bg-danger-soft px-3 py-2 text-sm text-danger sm:ml-12">{{ $doc->note }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @else
        <x-empty-state title="Belum ada pendaftaran PPDB" description="Akun ini belum memiliki data pendaftaran. Hubungi panitia madrasah untuk bantuan." />
    @endif
</x-layouts.dashboard>
