<x-layouts.dashboard title="Kartu Tagihan SPP Santri">
    <x-page-header
        title="Kartu Tagihan SPP Bulanan"
        :breadcrumbs="['Keuangan' => null, 'Tagihan SPP' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('siswa.spp.history') }}" class="btn-outline">
                <x-icon name="clock" class="size-4" />
                <span>Riwayat Pembayaran Lengkap</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Ringkasan Keuangan Siswa -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <x-stat-card
            icon="credit-card"
            label="Total Tagihan Tersimpan"
            :value="'Rp ' . number_format($totalBills, 0, ',', '.')"
            color="info"
        />
        <x-stat-card
            icon="check-circle"
            label="Total Sudah Terbayar"
            :value="'Rp ' . number_format($totalPaid, 0, ',', '.')"
            color="primary"
        />
        <x-stat-card
            icon="alert-circle"
            label="Tunggakan Jatuh Tempo"
            :value="'Rp ' . number_format($totalOverdue, 0, ',', '.')"
            color="danger"
        />
        <x-stat-card
            icon="wallet"
            label="Sisa Tagihan Belum Lunas"
            :value="'Rp ' . number_format($totalRemaining, 0, ',', '.')"
            color="neutral"
        />
    </div>

    <!-- 12 KARTU BULANAN SPP (Sesuai Bagian 8.4 & 9 design.md) -->
    <div class="card mb-8">
        <div class="flex items-center justify-between pb-3 border-b border-line mb-6">
            <div>
                <h3 class="font-bold text-base text-ink flex items-center gap-2">
                    <x-icon name="calendar" class="size-5 text-primary" />
                    <span>Kartu Tagihan SPP · Seluruh Periode</span>
                </h3>
                <p class="text-xs text-muted mt-0.5">Status tagihan tersimpan menurut bulan dan tahun kalender.</p>
            </div>
            <div class="hidden sm:flex items-center gap-3 text-xs">
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-emerald-500"></span> Lunas</span>
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-amber-500"></span> Belum Lunas</span>
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-rose-500"></span> Menunggak</span>
            </div>
        </div>

        @if($bills->isEmpty())
            <div class="text-center py-8 text-xs text-muted">
                <x-icon name="credit-card" class="size-10 text-muted mx-auto mb-2 opacity-50" />
                <p>Belum ada rincian tagihan SPP untuk tahun ajaran ini.</p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach($bills as $bill)
                    @php
                        $cardBg = match($bill->computed_status) {
                            'paid' => 'bg-secondary border-emerald-300',
                            'overdue' => 'bg-danger-soft border-danger/30',
                            default => 'bg-surface border-line',
                        };
                    @endphp
                    <div class="rounded-xl border p-4 transition-all hover:shadow-sm {{ $cardBg }}">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <div>
                                <h4 class="font-bold text-ink text-sm">{{ $bill->month_name }}</h4>
                                <span class="text-[11px] text-muted">{{ $bill->year }}</span>
                            </div>
                            <x-status-badge :status="$bill->computed_status" type="spp" />
                        </div>

                        <div class="mt-3 pt-3 border-t border-line/60 flex items-end justify-between">
                            <div>
                                <span class="text-[10px] text-muted block">Besaran SPP:</span>
                                <span class="font-mono font-bold text-ink text-sm">
                                    Rp {{ number_format($bill->amount, 0, ',', '.') }}
                                </span>
                            </div>

                            @if($bill->status === \App\Enums\SppBillStatus::PAID && $bill->payment && !$bill->payment->isVoided())
                                <a href="{{ route('siswa.spp.receipt', $bill->payment) }}" target="_blank" class="btn-ghost text-primary text-xs py-1 px-2 font-bold" title="Unduh Kwitansi">
                                    <x-icon name="printer" class="size-3.5" />
                                    <span>Kwitansi</span>
                                </a>
                            @else
                                <span class="text-[10px] text-muted">
                                    Jatuh tempo: {{ $bill->due_date ? $bill->due_date->format('d/m') : '-' }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- TABEL RIWAYAT TRANSAKSI TERAKHIR -->
    <div class="card">
        <div class="flex items-center justify-between pb-3 border-b border-line mb-4">
            <h3 class="font-bold text-sm text-ink flex items-center gap-2">
                <x-icon name="file-text" class="size-4 text-primary" />
                <span>Transaksi Pembayaran Terakhir</span>
            </h3>
            <a href="{{ route('siswa.spp.history') }}" class="text-xs font-semibold text-primary hover:underline">
                Lihat Semua &rarr;
            </a>
        </div>

        @if($recentPayments->isEmpty())
            <p class="text-xs text-muted text-center py-4">Belum ada transaksi pembayaran yang tercatat.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-surface-alt text-muted uppercase border-b border-line">
                        <tr>
                            <th class="py-2.5 px-3">No. Kwitansi</th>
                            <th class="py-2.5 px-3">Tanggal Bayar</th>
                            <th class="py-2.5 px-3">Bulan yang Dibayar</th>
                            <th class="py-2.5 px-3">Total</th>
                            <th class="py-2.5 px-3">Metode</th>
                            <th class="py-2.5 px-3 text-right">Kwitansi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($recentPayments as $payment)
                            <tr>
                                <td class="py-2.5 px-3 font-mono font-bold text-primary">{{ $payment->receipt_number }}</td>
                                <td class="py-2.5 px-3">{{ $payment->paid_at ? $payment->paid_at->format('d/m/Y') : '-' }}</td>
                                <td class="py-2.5 px-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($payment->bills as $b)
                                            <span class="inline-block bg-surface px-1.5 py-0.5 rounded text-[10px] font-medium border border-line">
                                                {{ $b->month_name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 font-mono font-bold text-ink">
                                    Rp {{ number_format($payment->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 uppercase text-[10px] font-bold">
                                    {{ $payment->method->label() }}
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    <a href="{{ route('siswa.spp.receipt', $payment) }}" target="_blank" class="btn-outline text-xs py-1 px-2.5 font-bold">
                                        <x-icon name="printer" class="size-3" />
                                        <span>Unduh PDF</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.dashboard>
