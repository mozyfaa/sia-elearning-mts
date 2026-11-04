<x-layouts.dashboard title="Rincian SPP - {{ $student->full_name }}">
    <x-page-header
        title="Rincian Status SPP Santri"
        :breadcrumbs="['Wali Kelas' => route('guru.classes.index'), 'Kelas ' . $classroom->name => route('guru.classes.show', $classroom), $student->full_name => null]"
    >
        <x-slot:actions>
            <a href="{{ route('guru.classes.show', $classroom) }}" class="btn-outline">
                <x-icon name="arrow-left" class="size-4" />
                <span>Kembali ke Kelas</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Header Santri -->
    <div class="card mb-6">
        <div class="flex items-center gap-4">
            <div class="size-12 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center text-sm">
                {{ substr($student->full_name, 0, 2) }}
            </div>
            <div>
                <h3 class="font-bold text-ink text-base">{{ $student->full_name }}</h3>
                <p class="text-xs text-muted">
                    NIS: <span class="font-mono font-bold text-ink">{{ $student->nis }}</span> &bull;
                    Kelas: <span class="font-bold text-primary">{{ $classroom->name }}</span> &bull;
                    Ayah: {{ $student->father_name }} · Ibu: {{ $student->mother_name }} · Wali: {{ $student->guardian_name ?? '-' }} ({{ $student->guardian_phone ?? '-' }})
                </p>
            </div>
        </div>
    </div>

    <!-- Grid 12 Bulan -->
    <div class="card mb-6">
        <h4 class="font-bold text-sm text-ink mb-4 pb-2 border-b border-line flex items-center justify-between">
            <span>Riwayat Tagihan SPP (Seluruh Tahun Ajaran)</span>
            <span class="text-xs text-muted font-normal">Pemantauan wali kelas</span>
        </h4>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
            @forelse($student->sppBills as $bill)
                <div class="p-3 rounded-xl border text-xs {{ $bill->status === \App\Enums\SppBillStatus::PAID ? 'bg-emerald-50/50 border-emerald-200' : ($bill->computed_status === 'overdue' ? 'bg-danger-soft border-danger/30' : 'bg-surface border-line') }}">
                    <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                        <strong class="text-ink">{{ $bill->month_name }}</strong>
                        <x-status-badge :status="$bill->computed_status" type="spp" />
                    </div>
                    <div class="text-[11px] text-muted">{{ $bill->year }} · {{ $bill->academicYear->name }}</div>
                    <div class="mt-2 font-mono font-bold text-ink text-xs">
                        Rp {{ number_format($bill->amount, 0, ',', '.') }}
                    </div>
                </div>
            @empty
                <p>Belum ada tagihan SPP.</p>
            @endforelse
        </div>
    </div>

    <p class="mt-4 text-sm text-muted">Riwayat berikut hanya menampilkan pembayaran yang tidak dibatalkan.</p>
    @if($student->payments->isNotEmpty())
        <div class="card">
            <h4 class="font-bold text-sm text-ink mb-4 pb-2 border-b border-line">
                Catatan Transaksi Pembayaran
            </h4>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-surface-alt text-muted uppercase border-b border-line">
                        <tr>
                            <th class="py-2.5 px-3">No. Kwitansi</th>
                            <th class="py-2.5 px-3">Tanggal Bayar</th>
                            <th class="py-2.5 px-3">Bulan</th>
                            <th class="py-2.5 px-3">Total</th>
                            <th class="py-2.5 px-3">Metode</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($student->payments as $p)
                            <tr>
                                <td class="py-2 px-3 font-mono font-bold text-primary">{{ $p->receipt_number }}</td>
                                <td class="py-2 px-3">{{ $p->paid_at ? $p->paid_at->format('d/m/Y') : '-' }}</td>
                                <td class="py-2 px-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($p->bills as $b)
                                            <span class="inline-block bg-surface px-1.5 py-0.5 rounded text-[10px] border border-line">
                                                {{ $b->month_name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="py-2 px-3 font-mono font-bold text-ink">Rp {{ number_format($p->total_amount, 0, ',', '.') }}</td>
                                <td class="py-2 px-3 uppercase text-[10px] font-bold">{{ $p->method->label() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <p class="card">Belum ada pembayaran yang berlaku.</p>
    @endif
</x-layouts.dashboard>
