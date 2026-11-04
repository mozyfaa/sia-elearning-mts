<x-layouts.dashboard title="Riwayat Pembayaran SPP">
    <x-page-header
        title="Riwayat Seluruh Pembayaran SPP"
        :breadcrumbs="['Keuangan' => null, 'Tagihan SPP' => route('siswa.spp.index'), 'Riwayat' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('siswa.spp.index') }}" class="btn-secondary">
                <x-icon name="arrow-left" class="size-4" />
                <span>Kembali ke Kartu SPP</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @if($payments->isEmpty())
        <x-empty-state
            icon="receipt"
            title="Belum Ada Pembayaran"
            description="Anda belum memiliki riwayat transaksi pembayaran SPP yang tercatat."
            actionLabel="Lihat Tagihan"
            :actionUrl="route('siswa.spp.index')"
        />
    @else
        <div class="card p-0 overflow-hidden">
            <x-data-table :paginator="$payments">
                <thead>
                    <tr>
                        <th>No. Kwitansi</th>
                        <th>Tanggal Bayar</th>
                        <th>Bulan yang Dibayar</th>
                        <th>Total Pembayaran</th>
                        <th>Metode</th>
                        <th>Petugas Kasir</th>
                        <th class="w-32 text-right">Kwitansi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $payment)
                        <tr>
                            <td>
                                <span class="font-mono font-bold text-primary text-xs">{{ $payment->receipt_number }}</span>
                            </td>
                            <td>
                                <span class="text-xs text-ink">{{ $payment->paid_at ? $payment->paid_at->translatedFormat('d F Y') : '-' }}</span>
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @foreach($payment->bills as $b)
                                        <span class="inline-block bg-surface px-2 py-0.5 rounded text-[11px] font-medium border border-line">
                                            {{ $b->month_name }} {{ $b->year }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <span class="font-mono font-bold text-ink text-xs">
                                    Rp {{ number_format($payment->total_amount, 0, ',', '.') }}
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-info text-[10px] uppercase font-bold">{{ $payment->method->label() }}</span>
                            </td>
                            <td class="text-xs text-muted">
                                {{ $payment->receiver->name ?? '-' }}
                            </td>
                            <td class="text-right">
                                @if($payment->canBePrinted())<a href="{{ route('siswa.spp.receipt', $payment) }}" target="_blank" class="btn-outline text-xs py-1 px-2.5 font-bold">
                                    <x-icon name="printer" class="size-3" />
                                    <span>Unduh PDF</span>
                                </a>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        </div>
    @endif
</x-layouts.dashboard>
