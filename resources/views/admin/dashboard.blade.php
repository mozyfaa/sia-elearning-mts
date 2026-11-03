<x-layouts.dashboard title="Dashboard Admin">
    <x-page-header
        title="Dashboard Utama"
        :breadcrumbs="['Dashboard' => null]"
    />

    <!-- Statistik Cards Grid -->
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4 md:gap-6 mb-8">
        <x-stat-card
            label="Siswa Aktif"
            :value="number_format($activeStudentsCount, 0, ',', '.')"
            icon="academic-cap"
            color="primary"
        />
        <x-stat-card
            label="Pendaftar PPDB"
            :value="number_format($ppdbApplicantsCount, 0, ',', '.')"
            icon="document-check"
            color="info"
        />
        <x-stat-card
            label="Pemasukan Bulan Ini"
            :value="'Rp ' . number_format($monthlyIncome, 0, ',', '.')"
            icon="banknote"
            color="primary"
        />
        <x-stat-card
            label="Total Tunggakan"
            :value="'Rp ' . number_format($totalArrears, 0, ',', '.')"
            icon="alert-circle"
            color="danger"
        />
    </div>

    <!-- Grafik Visualisasi Data (Chart.js via CDN) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <x-chart-card
            id="chartPpdb"
            title="Pendaftar PPDB per Gelombang"
            subtitle="Distribusi jumlah calon santri per gelombang pendaftaran aktif"
        />

        <x-chart-card
            id="chartRevenue"
            title="Tren Pemasukan SPP Bulanan"
            subtitle="Penerimaan pembayaran SPP per bulan (Tahun Ajaran Aktif)"
        />
    </div>

    <!-- Quick Info Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Pendaftar Menunggu Verifikasi -->
        <div class="card p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-base text-ink">Pendaftar Menunggu Verifikasi</h3>
                <a href="{{ route('admin.ppdb.index') }}" class="text-xs font-semibold text-primary hover:underline">
                    Lihat Semua
                </a>
            </div>

            @if($pendingRegistrations->isEmpty())
                <p class="text-xs text-muted py-6 text-center">Tidak ada pendaftar yang sedang menunggu verifikasi berkas saat ini.</p>
            @else
                <div class="divide-y divide-line">
                    @foreach($pendingRegistrations as $reg)
                        <div class="py-3 flex items-center justify-between">
                            <div>
                                <span class="font-bold text-sm text-ink block">{{ $reg->full_name }}</span>
                                <span class="text-xs text-muted">{{ $reg->registration_number }} &bull; {{ $reg->track->name }}</span>
                            </div>
                            <a href="{{ route('admin.ppdb.show', $reg) }}" class="btn-outline text-xs py-1.5 px-3">
                                Periksa
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Pembayaran SPP Terbaru -->
        <div class="card p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-base text-ink">Pembayaran SPP Terbaru</h3>
                <a href="{{ route('admin.spp-payments.index') }}" class="text-xs font-semibold text-primary hover:underline">
                    Lihat Semua
                </a>
            </div>

            @if($recentPayments->isEmpty())
                <p class="text-xs text-muted py-6 text-center">Belum ada transaksi pembayaran SPP yang tercatat.</p>
            @else
                <div class="divide-y divide-line">
                    @foreach($recentPayments as $payment)
                        <div class="py-3 flex items-center justify-between">
                            <div>
                                <span class="font-bold text-sm text-ink block">{{ $payment->student->full_name }}</span>
                                <span class="text-xs text-muted">{{ $payment->receipt_number }} &bull; Kelas {{ $payment->student->classroom->name }}</span>
                            </div>
                            <div class="text-right">
                                <span class="font-extrabold text-sm text-primary block tabular-nums">
                                    Rp {{ number_format($payment->total_amount, 0, ',', '.') }}
                                </span>
                                <span class="text-[11px] text-muted">{{ $payment->paid_at->format('d M Y') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Inisialisasi Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Chart PPDB per Gelombang (Bar Chart)
            const ctxPpdb = document.getElementById('chartPpdb');
            if (ctxPpdb) {
                new Chart(ctxPpdb, {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($waveLabels) !!},
                        datasets: [{
                            label: 'Jumlah Pendaftar',
                            data: {!! json_encode($waveCounts) !!},
                            backgroundColor: '#047857',
                            borderColor: '#065f46',
                            borderWidth: 1,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, font: { family: 'Plus Jakarta Sans', size: 11 } }
                            },
                            x: {
                                ticks: { font: { family: 'Plus Jakarta Sans', size: 11 } }
                            }
                        }
                    }
                });
            }

            // 2. Chart Pemasukan SPP per Bulan (Line / Area Chart)
            const ctxRevenue = document.getElementById('chartRevenue');
            if (ctxRevenue) {
                new Chart(ctxRevenue, {
                    type: 'line',
                    data: {
                        labels: {!! json_encode($revenueLabels) !!},
                        datasets: [{
                            label: 'Pemasukan (Rp)',
                            data: {!! json_encode($revenueData) !!},
                            borderColor: '#047857',
                            backgroundColor: 'rgba(4, 120, 87, 0.1)',
                            fill: true,
                            tension: 0.3,
                            borderWidth: 2,
                            pointBackgroundColor: '#047857',
                            pointRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        let val = context.parsed.y || 0;
                                        return 'Pemasukan: Rp ' + new Intl.NumberFormat('id-ID').format(val);
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(val) {
                                        return 'Rp ' + (val / 1000).toLocaleString('id-ID') + 'k';
                                    },
                                    font: { family: 'Plus Jakarta Sans', size: 10 }
                                }
                            },
                            x: {
                                ticks: { font: { family: 'Plus Jakarta Sans', size: 10 } }
                            }
                        }
                    }
                });
            }
        });
    </script>
</x-layouts.dashboard>
