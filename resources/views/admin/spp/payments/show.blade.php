<x-layouts.dashboard title="Detail Kwitansi - {{ $sppPayment->receipt_number }}">
    <div x-data="{ voidModalOpen: false }">
        <x-page-header
            title="Detail Kwitansi Pembayaran SPP"
            :breadcrumbs="['Keuangan SPP' => null, 'Pembayaran' => route('admin.spp-payments.index'), $sppPayment->receipt_number => null]"
        >
            <x-slot:actions>
                <a href="{{ route('admin.spp-payments.index') }}" class="btn-secondary">
                    <x-icon name="arrow-left" class="size-4" />
                    <span>Kembali</span>
                </a>
                @if($sppPayment->canBePrinted())
                    <a href="{{ route('admin.spp-payments.receipt', $sppPayment) }}" target="_blank" class="btn-primary">
                        <x-icon name="printer" class="size-4" />
                        <span>Cetak Kwitansi PDF</span>
                    </a>
                @endif
                @if(auth()->user()->isSuperAdmin() && !$sppPayment->isVoided())
                    <button type="button" @click="voidModalOpen = true" class="btn-ghost text-danger hover:bg-danger-soft">
                        <x-icon name="x-circle" class="size-4" />
                        <span>Batalkan Pembayaran (Void)</span>
                    </button>
                @endif
            </x-slot:actions>
        </x-page-header>

        <!-- BANNER VOID JIKA TRANSAKSI DIBATALKAN -->
        @if($sppPayment->isVoided())
            <div class="mb-6 p-4 rounded-xl bg-danger-soft border border-danger/30 text-danger text-xs">
                <div class="flex items-start gap-3">
                    <x-icon name="alert-triangle" class="size-5 shrink-0 mt-0.5" />
                    <div>
                        <h4 class="font-bold text-sm">Transaksi Pembayaran Ini Telah Dibatalkan (Void)</h4>
                        <p class="mt-1">
                            Dibatalkan oleh: <strong>{{ $sppPayment->voidedBy->name ?? 'Superadmin' }}</strong> pada {{ $sppPayment->voided_at ? $sppPayment->voided_at->translatedFormat('d F Y H:i') : '-' }} WIB.
                        </p>
                        <p class="mt-1 font-semibold">
                            Alasan Pembatalan: "{{ $sppPayment->void_reason }}"
                        </p>
                        <p class="mt-1 text-[11px] text-muted">
                            Catatan: Seluruh bulan tagihan terkait telah dikembalikan secara otomatis ke status Belum Lunas. Kwitansi ini tidak dapat dicetak kembali.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- KOLOM KIRI (2/3): RINCIAN TRANSAKSI & BULAN DIBAYAR -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Data Kwitansi & Rincian Bulan -->
                <div class="card">
                    <div class="flex items-center justify-between pb-3 border-b border-line mb-4">
                        <div>
                            <span class="text-xs text-muted">Nomor Kwitansi Resmi:</span>
                            <h3 class="font-mono text-lg font-bold {{ $sppPayment->isVoided() ? 'line-through text-danger' : 'text-primary' }}">
                                {{ $sppPayment->receipt_number }}
                            </h3>
                        </div>
                        <div>
                            @if($sppPayment->isVoided())
                                <span class="badge badge-danger">Dibatalkan (Void)</span>
                            @else
                                <span class="badge badge-success">Sah / Berhasil</span>
                            @endif
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-surface-alt text-muted uppercase border-b border-line">
                                <tr>
                                    <th class="py-2.5 px-3">No</th>
                                    <th class="py-2.5 px-3">Bulan Tagihan</th>
                                    <th class="py-2.5 px-3">Tahun</th>
                                    <th class="py-2.5 px-3 text-right">Nominal</th>
                                    <th class="py-2.5 px-3 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach($sppPayment->bills as $index => $bill)
                                    <tr>
                                        <td class="py-2.5 px-3 text-muted">{{ $index + 1 }}</td>
                                        <td class="py-2.5 px-3 font-bold text-ink">
                                            SPP Bulan {{ $bill->month_name }}
                                        </td>
                                        <td class="py-2.5 px-3 text-muted">{{ $bill->year }}</td>
                                        <td class="py-2.5 px-3 font-mono font-bold text-ink text-right">
                                            Rp {{ number_format($bill->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <x-status-badge :status="$bill->computed_status" type="spp" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-line bg-surface font-bold text-xs">
                                <tr>
                                    <td colspan="3" class="py-3 px-3 text-right text-ink">TOTAL PEMBAYARAN:</td>
                                    <td class="py-3 px-3 text-right font-mono text-primary text-sm">
                                        Rp {{ number_format($sppPayment->total_amount, 0, ',', '.') }}
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="mt-4 p-3 rounded-lg bg-surface border border-line text-xs italic text-primary">
                        <strong>Terbilang:</strong> {{ \App\Services\Terbilang::make($sppPayment->total_amount) }}
                    </div>

                    @if($sppPayment->note)
                        <div class="mt-4 p-3 rounded-lg bg-surface-alt text-xs">
                            <strong class="text-ink block mb-0.5">Catatan Kasir:</strong>
                            <p class="text-muted">{{ $sppPayment->note }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- KOLOM KANAN (1/3): DATA SANTRI & PETUGAS -->
            <div class="space-y-6">
                <!-- Info Santri -->
                <div class="card">
                    <h4 class="font-bold text-xs uppercase tracking-wider text-muted mb-3 pb-2 border-b border-line flex items-center gap-2">
                        <x-icon name="user" class="size-4 text-primary" />
                        <span>Identitas Santri</span>
                    </h4>

                    <div class="space-y-2 text-xs">
                        <div>
                            <span class="text-muted block">Nama Lengkap:</span>
                            <a href="{{ route('admin.students.show', $sppPayment->student) }}" class="font-bold text-ink hover:text-primary">
                                {{ $sppPayment->student->full_name }}
                            </a>
                        </div>
                        <div>
                            <span class="text-muted block">NIS / NISN:</span>
                            <span class="font-mono text-ink">{{ $sppPayment->student->nis }} / {{ $sppPayment->student->nisn ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-muted block">Kelas:</span>
                            <span class="font-bold text-primary">Kelas {{ $sppPayment->student->classroom->name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-muted block">Tahun Masuk:</span>
                            <span class="text-ink">{{ $sppPayment->student->entryAcademicYear->name ?? '-' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Info Pembayaran -->
                <div class="card">
                    <h4 class="font-bold text-xs uppercase tracking-wider text-muted mb-3 pb-2 border-b border-line flex items-center gap-2">
                        <x-icon name="info" class="size-4 text-primary" />
                        <span>Rincian Transaksi</span>
                    </h4>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between py-1 border-b border-line">
                            <span class="text-muted">Tanggal Bayar:</span>
                            <strong class="text-ink">{{ $sppPayment->paid_at ? $sppPayment->paid_at->translatedFormat('d F Y') : '-' }}</strong>
                        </div>
                        <div class="flex justify-between py-1 border-b border-line">
                            <span class="text-muted">Metode:</span>
                            <span class="badge badge-info text-[10px] uppercase font-bold">{{ $sppPayment->method->label() }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-line">
                            <span class="text-muted">Petugas Kasir:</span>
                            <strong class="text-ink">{{ $sppPayment->receiver->name ?? '-' }}</strong>
                        </div>
                        <div class="flex justify-between py-1">
                            <span class="text-muted">Waktu Catat:</span>
                            <span class="text-muted text-[11px]">{{ $sppPayment->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                    </div>

                    @if($sppPayment->proof_path)
                        <div class="mt-4 pt-3 border-t border-line">
                            <a href="{{ route('admin.spp-payments.proof', $sppPayment) }}" target="_blank" class="btn-secondary w-full text-xs justify-center">
                                <x-icon name="download" class="size-3.5" />
                                <span>Unduh Bukti Transaksi</span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- MODAL VOID / PEMBATALAN PEMBAYARAN -->
        @if(auth()->user()->isSuperAdmin() && !$sppPayment->isVoided())
            <div
                x-show="voidModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink/50"
                @keydown.escape.window="voidModalOpen = false"
            >
                <div class="card max-w-md w-full bg-white p-6 shadow-xl" @click.outside="voidModalOpen = false">
                    <h3 class="text-base font-bold text-danger mb-2 flex items-center gap-2">
                        <x-icon name="alert-triangle" class="size-5 text-danger" />
                        <span>Konfirmasi Pembatalan (Void) Pembayaran</span>
                    </h3>
                    <p class="text-xs text-muted mb-4 leading-relaxed">
                        Tindakan ini akan membatalkan kwitansi <strong>{{ $sppPayment->receipt_number }}</strong> dan mengembalikan semua bulan tagihan terkait ke status <strong>Belum Lunas</strong>.
                    </p>

                    <form method="POST" action="{{ route('admin.spp-payments.void', $sppPayment) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="form-label text-xs">Alasan Pembatalan <span class="text-danger">*</span></label>
                            <textarea name="void_reason" rows="3" class="form-input text-xs" placeholder="Contoh: Kesalahan input nominal atau salah memilih nama santri..." required></textarea>
                        </div>

                        <div class="pt-3 border-t border-line flex items-center justify-end gap-2">
                            <button type="button" @click="voidModalOpen = false" class="btn-ghost text-xs">Tutup</button>
                            <button type="submit" class="btn-danger text-xs">
                                <span>Ya, Batalkan Pembayaran</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-layouts.dashboard>
