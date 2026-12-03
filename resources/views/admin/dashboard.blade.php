<x-layouts.dashboard title="Dasbor Administrasi">
    <x-page-header title="Dasbor Madrasah">
        <x-slot:actions><a href="{{ route('admin.reports.index') }}" class="btn-outline">Buka Laporan</a></x-slot:actions>
    </x-page-header>
    <p class="mb-6 text-sm text-muted">Assalamu'alaikum, {{ auth()->user()->name }}. Ringkasan diperbarui setiap halaman dimuat ulang.</p>
    @include('admin.content.errors')
    <form action="{{ route('admin.dashboard') }}" class="card mb-6 grid gap-4 sm:grid-cols-3">
        <x-form-field type="select" name="academic_year_id" label="Tahun Ajaran PPDB & Rombel">
            @if(!$selectedYear)<option value="">Belum ada tahun ajaran aktif</option>@endif
            @foreach($years as $year)<option value="{{ $year->id }}" @selected($selectedYear?->id === $year->id)>{{ $year->name }}{{ $year->is_active ? ' (Aktif)' : '' }}</option>@endforeach
        </x-form-field>
        <x-form-field type="number" name="calendar_year" label="Tahun Kalender Grafik SPP" :value="$calendarYear" min="1900" max="2100" />
        <div class="flex flex-wrap items-end gap-2"><button class="btn-primary">Terapkan</button><a class="btn-ghost" href="{{ route('admin.dashboard') }}">Reset</a></div>
    </form>
    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card icon="users" label="Siswa Aktif" :value="number_format($activeStudentsCount,0,',','.')" description="Status akademik aktif · seluruh madrasah" />
        <x-stat-card icon="academic-cap" label="Profil Guru" :value="number_format($teachersCount,0,',','.')" description="Jumlah profil guru dalam master data" />
        <x-stat-card icon="building-library" label="Rombongan Belajar" :value="number_format($classroomsCount,0,',','.')" :description="$selectedYear?->name ?? 'Belum ada tahun ajaran aktif'" />
        <x-stat-card icon="document-check" label="Pendaftar PPDB" :value="number_format($ppdbApplicantsCount,0,',','.')" :description="$selectedYear?->name ?? 'Pilih tahun ajaran untuk melihat data'" />
        <x-stat-card icon="banknote" label="Pemasukan SPP Bulan Ini" :value="'Rp '.number_format($monthlyIncome,0,',','.')" :description="'Transaksi sah · '.today()->locale('id')->translatedFormat('F Y').' · semua tahun tagihan'" />
        <x-stat-card icon="clock" label="Total Tunggakan SPP" :value="'Rp '.number_format($totalArrears,0,',','.')" description="Seluruh periode · termasuk siswa tidak aktif" />
    </div>
    <div class="mb-8 grid min-w-0 gap-6 xl:grid-cols-2">
        <x-chart-card id="chartPpdb" title="Pendaftar per Gelombang & Jalur"
            :subtitle="'Seluruh status pendaftaran · '.($selectedYear?->name ?? 'Tahun ajaran belum dipilih')"
            :hasData="array_sum(array_merge(...array_column($ppdbChart['datasets'],'data'))) > 0"
            emptyMessage="Belum ada data pendaftar untuk periode ini">
            <div data-dashboard-chart="ppdb" data-chart="{{ json_encode($ppdbChart) }}" hidden></div>
            <details class="mt-4 text-sm"><summary class="cursor-pointer font-semibold text-primary">Lihat angka pendaftar</summary>
                <div class="table-wrap mt-3"><table class="table"><thead><tr><th>Gelombang</th>@foreach($ppdbChart['datasets'] as $dataset)<th>{{ $dataset['label'] }}</th>@endforeach</tr></thead>
                <tbody>@foreach($ppdbChart['labels'] as $i=>$label)<tr><td>{{ $label }}</td>@foreach($ppdbChart['datasets'] as $dataset)<td>{{ $dataset['data'][$i] }}</td>@endforeach</tr>@endforeach</tbody></table></div>
            </details>
        </x-chart-card>
        <x-chart-card id="chartRevenue" title="Pemasukan SPP per Bulan"
            :subtitle="'Januari–Desember '.$calendarYear.' · tanggal bayar, semua tahun tagihan'"
            :hasData="array_sum($revenueChart['datasets'][0]['data']) > 0"
            emptyMessage="Belum ada pembayaran sah untuk periode ini">
            <div data-dashboard-chart="revenue" data-chart="{{ json_encode($revenueChart) }}" hidden></div>
            <p class="mt-4 text-sm font-semibold text-primary">Total tahun {{ $calendarYear }}: Rp {{ number_format(array_sum($revenueChart['datasets'][0]['data']),0,',','.') }}</p>
            <details class="mt-3 text-sm"><summary class="cursor-pointer font-semibold text-primary">Lihat angka pemasukan</summary>
                <div class="table-wrap mt-3"><table class="table"><thead><tr><th>Bulan</th><th>Pemasukan Sah (Rp)</th></tr></thead>
                <tbody>@foreach($revenueChart['labels'] as $i=>$label)<tr><td>{{ $label }} {{ $calendarYear }}</td><td>{{ number_format($revenueChart['datasets'][0]['data'][$i],0,',','.') }}</td></tr>@endforeach</tbody></table></div>
            </details>
        </x-chart-card>
    </div>
    <div class="grid min-w-0 gap-6 xl:grid-cols-2">
        <section class="card min-w-0">
            <h2 class="text-lg font-bold">Pendaftar Menunggu Verifikasi</h2>
            <p class="help mb-4">{{ $selectedYear?->name ?? 'Tahun ajaran belum dipilih' }} · lima pengiriman terbaru</p>
            @forelse($pendingRegistrations as $reg)
                <article class="border-t border-line py-4">
                    <h3 class="font-semibold break-words">{{ $reg->full_name }}</h3>
                    <p class="mt-1 break-words text-sm text-muted">{{ $reg->registration_number }} · {{ $reg->wave->name }} · {{ $reg->track->name }}</p>
                    <p class="my-2 text-xs text-muted">Dikirim {{ $reg->submitted_at?->format('d/m/Y H:i') ?? '—' }}</p>
                    <a class="btn-outline" href="{{ route('admin.ppdb.show',$reg) }}">Periksa Pendaftaran</a>
                </article>
            @empty <x-empty-state title="Tidak ada pendaftar yang menunggu verifikasi." /> @endforelse
        </section>
        <section class="card min-w-0">
            <h2 class="text-lg font-bold">Pembayaran Sah Terbaru</h2>
            <p class="help mb-4">Lima tanggal bayar terbaru · seluruh periode</p>
            @forelse($recentPayments as $payment)
                <article class="border-t border-line py-4">
                    <h3 class="font-semibold break-words">{{ $payment->student->full_name }}</h3>
                    <p class="mt-1 break-words text-sm text-muted">{{ $payment->receipt_number }} · {{ $payment->method->label() }} · {{ $payment->paid_at->format('d/m/Y') }}</p>
                    <p class="my-2 font-bold tabular-nums text-primary">Rp {{ number_format($payment->total_amount,0,',','.') }}</p>
                    <a class="btn-outline" href="{{ route('admin.spp-payments.show',$payment) }}">Detail Pembayaran</a>
                </article>
            @empty <x-empty-state title="Belum ada transaksi pembayaran sah." /> @endforelse
        </section>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js" defer></script>
</x-layouts.dashboard>
