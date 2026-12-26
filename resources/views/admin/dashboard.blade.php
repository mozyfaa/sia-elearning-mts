<x-layouts.dashboard title="Dasbor Administrasi">
    <x-page-header
        title="Dasbor Madrasah"
        :subtitle="'Assalamu\'alaikum, '.auth()->user()->name.'. Ringkasan operasional akademik dan keuangan diperbarui setiap halaman dimuat.'"
    >
        <x-slot:actions>
            <a href="{{ route('admin.reports.index') }}" class="btn-outline">
                <x-icon name="chart-bar" class="size-4" />
                <span>Buka Laporan</span>
            </a>
        </x-slot:actions>
    </x-page-header>
    @include('admin.content.errors')
    <form method="GET" action="{{ route('admin.dashboard') }}" class="card mb-6 grid items-end gap-4 p-4 sm:grid-cols-2 md:p-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,13rem)_auto]">
        <x-form-field type="select" name="academic_year_id" label="Tahun Ajaran PPDB & Rombel">
            @if(!$selectedYear)<option value="">Belum ada tahun ajaran aktif</option>@endif
            @foreach($years as $year)<option value="{{ $year->id }}" @selected($selectedYear?->id === $year->id)>{{ $year->name }}{{ $year->is_active ? ' (Aktif)' : '' }}</option>@endforeach
        </x-form-field>
        <x-form-field type="number" name="calendar_year" label="Tahun Kalender Grafik SPP" :value="$calendarYear" min="1900" max="2100" />
        <div class="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-1">
            <button type="submit" class="btn-primary flex-1 sm:flex-none">Terapkan</button>
            <a class="btn-ghost" href="{{ route('admin.dashboard') }}">Reset</a>
        </div>
    </form>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-xs font-bold uppercase tracking-wider text-muted">Ringkasan Akademik &amp; PPDB</h2>
        <span class="text-xs text-muted">{{ $selectedYear?->name ?? 'Belum ada tahun ajaran aktif' }}</span>
    </div>
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card icon="users" color="primary" label="Siswa Aktif" :value="number_format($activeStudentsCount,0,',','.')" description="Status akademik aktif · seluruh madrasah" />
        <x-stat-card icon="academic-cap" color="info" label="Profil Guru" :value="number_format($teachersCount,0,',','.')" description="Jumlah profil guru dalam master data" />
        <x-stat-card icon="building-library" color="info" label="Rombongan Belajar" :value="number_format($classroomsCount,0,',','.')" :description="$selectedYear?->name ?? 'Belum ada tahun ajaran aktif'" />
        <x-stat-card icon="document-check" color="accent" label="Pendaftar PPDB" :value="number_format($ppdbApplicantsCount,0,',','.')" :description="$selectedYear?->name ?? 'Pilih tahun ajaran untuk melihat data'" />
    </div>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-xs font-bold uppercase tracking-wider text-muted">Ringkasan Keuangan SPP</h2>
        <span class="text-xs text-muted">Periode {{ today()->locale('id')->translatedFormat('F Y') }}</span>
    </div>
    <div class="mb-8 grid gap-4 md:grid-cols-2">
        <x-stat-card icon="banknote" color="primary" badge="Sah" label="Pemasukan SPP Bulan Ini" :value="'Rp '.number_format($monthlyIncome,0,',','.')" :description="'Transaksi sah · '.today()->locale('id')->translatedFormat('F Y').' · semua tahun tagihan'" />
        <x-stat-card icon="clock" :color="$totalArrears > 0 ? 'danger' : 'primary'" :badge="$totalArrears > 0 ? 'Perlu Pantauan' : 'Nihil'" label="Total Tunggakan SPP" :value="'Rp '.number_format($totalArrears,0,',','.')" description="Seluruh periode · termasuk siswa tidak aktif" />
    </div>

    <div class="mb-8 grid min-w-0 gap-6 xl:grid-cols-2">
        <x-chart-card id="chartPpdb" title="Pendaftar per Gelombang & Jalur"
            :subtitle="'Seluruh status pendaftaran · '.($selectedYear?->name ?? 'Tahun ajaran belum dipilih')"
            :badge="$selectedYear?->name ?? 'Belum dipilih'"
            :hasData="array_sum(array_merge(...array_column($ppdbChart['datasets'],'data'))) > 0"
            emptyMessage="Belum ada data pendaftar untuk periode ini">
            <div data-dashboard-chart="ppdb" data-chart="{{ json_encode($ppdbChart) }}" hidden></div>
            <details class="mt-4 text-sm">
                <summary class="text-sm">Lihat angka pendaftar</summary>
                <div class="table-wrap mt-2">
                    <table class="table">
                        <thead><tr><th>Gelombang</th>@foreach($ppdbChart['datasets'] as $dataset)<th class="tabular-nums">{{ $dataset['label'] }}</th>@endforeach</tr></thead>
                        <tbody>@foreach($ppdbChart['labels'] as $i=>$label)<tr><td class="font-medium text-ink">{{ $label }}</td>@foreach($ppdbChart['datasets'] as $dataset)<td class="tabular-nums">{{ $dataset['data'][$i] }}</td>@endforeach</tr>@endforeach</tbody>
                    </table>
                </div>
            </details>
        </x-chart-card>
        <x-chart-card id="chartRevenue" title="Pemasukan SPP per Bulan"
            :subtitle="'Januari–Desember '.$calendarYear.' · tanggal bayar, semua tahun tagihan'"
            :badge="'Tahun '.$calendarYear"
            :hasData="array_sum($revenueChart['datasets'][0]['data']) > 0"
            emptyMessage="Belum ada pembayaran sah untuk periode ini">
            <div data-dashboard-chart="revenue" data-chart="{{ json_encode($revenueChart) }}" hidden></div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-primary/15 bg-secondary px-3.5 py-2.5 text-sm">
                <span class="font-medium text-primary-dark">Total tahun {{ $calendarYear }}</span>
                <span class="font-extrabold tabular-nums text-primary-dark">Rp {{ number_format(array_sum($revenueChart['datasets'][0]['data']),0,',','.') }}</span>
            </div>
            <details class="mt-3 text-sm">
                <summary class="text-sm">Lihat angka pemasukan</summary>
                <div class="table-wrap mt-2">
                    <table class="table">
                        <thead><tr><th>Bulan</th><th>Pemasukan Sah (Rp)</th></tr></thead>
                        <tbody>@foreach($revenueChart['labels'] as $i=>$label)<tr><td class="font-medium text-ink">{{ $label }} {{ $calendarYear }}</td><td class="tabular-nums">{{ number_format($revenueChart['datasets'][0]['data'][$i],0,',','.') }}</td></tr>@endforeach</tbody>
                    </table>
                </div>
            </details>
        </x-chart-card>
    </div>

    <div class="grid min-w-0 gap-6 xl:grid-cols-2">
        <section class="card flex min-w-0 flex-col">
            <div class="mb-2 flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-bold text-ink">Pendaftar Menunggu Verifikasi</h2>
                        <span class="{{ $pendingRegistrations->isNotEmpty() ? 'badge-warning' : 'badge-info' }} tabular-nums">{{ $pendingRegistrations->count() }}</span>
                    </div>
                    <p class="help">{{ $selectedYear?->name ?? 'Tahun ajaran belum dipilih' }} · lima pengiriman terbaru</p>
                </div>
                <a href="{{ route('admin.ppdb.index') }}" class="btn-ghost shrink-0 text-xs font-semibold text-primary">
                    <span>Semua</span>
                    <x-icon name="chevron-right" class="size-4" />
                </a>
            </div>
            <div class="divide-y divide-line">
                @forelse($pendingRegistrations as $reg)
                    <article class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="break-words text-sm font-bold text-ink">{{ $reg->full_name }}</h3>
                                <span class="badge-info font-mono tabular-nums">{{ $reg->registration_number }}</span>
                            </div>
                            <p class="mt-1 break-words text-xs text-muted">{{ $reg->wave->name }} · {{ $reg->track->name }} · <span class="whitespace-nowrap">Dikirim {{ $reg->submitted_at?->format('d/m/Y H:i') ?? '—' }}</span></p>
                        </div>
                        <a class="btn-outline w-full shrink-0 px-3 py-2 text-xs sm:w-auto" href="{{ route('admin.ppdb.show',$reg) }}">Periksa Pendaftaran</a>
                    </article>
                @empty
                    <div class="py-3"><x-empty-state icon="document-check" title="Tidak ada pendaftar yang menunggu verifikasi." description="Seluruh pengiriman pada tahun ajaran ini telah ditangani atau belum masuk." /></div>
                @endforelse
            </div>
        </section>

        <section class="card flex min-w-0 flex-col">
            <div class="mb-2 flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
                <div class="min-w-0 flex-1">
                    <h2 class="text-lg font-bold text-ink">Pembayaran Sah Terbaru</h2>
                    <p class="help">Lima tanggal bayar terbaru · seluruh periode</p>
                </div>
                <a href="{{ route('admin.spp-payments.index') }}" class="btn-ghost shrink-0 text-xs font-semibold text-primary">
                    <span>Semua</span>
                    <x-icon name="chevron-right" class="size-4" />
                </a>
            </div>
            <div class="divide-y divide-line">
                @forelse($recentPayments as $payment)
                    <article class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <h3 class="break-words text-sm font-bold text-ink">{{ $payment->student->full_name }}</h3>
                            <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted">
                                <span class="font-mono whitespace-nowrap">{{ $payment->receipt_number }}</span>
                                <span class="badge-success">{{ $payment->method->label() }}</span>
                                <span class="tabular-nums whitespace-nowrap">{{ $payment->paid_at->format('d/m/Y') }}</span>
                            </p>
                        </div>
                        <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 sm:flex-col sm:items-end sm:gap-1.5">
                            <p class="text-sm font-extrabold tabular-nums text-primary-dark">Rp {{ number_format($payment->total_amount,0,',','.') }}</p>
                            <a class="btn-outline px-3 py-1.5 text-xs" href="{{ route('admin.spp-payments.show',$payment) }}">Detail Pembayaran</a>
                        </div>
                    </article>
                @empty
                    <div class="py-3"><x-empty-state icon="banknote" title="Belum ada transaksi pembayaran sah." description="Transaksi pembayaran SPP terbaru akan tampil di sini." /></div>
                @endforelse
            </div>
        </section>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js" defer></script>
</x-layouts.dashboard>
