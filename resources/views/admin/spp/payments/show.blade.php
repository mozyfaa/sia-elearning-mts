<x-layouts.dashboard title="Detail Kwitansi - {{ $sppPayment->receipt_number }}">
    <div x-data="{submitting:false}">
        <x-page-header
            title="Detail Kwitansi Pembayaran SPP"
            :breadcrumbs="['Keuangan SPP' => null, 'Pembayaran' => route('admin.spp-payments.index'), $sppPayment->receipt_number => null]"
        >
            <x-slot:actions>
                <a href="{{ route('admin.spp-payments.index') }}" class="btn-outline">
                    <x-icon name="arrow-left" class="size-4" />
                    <span>Kembali</span>
                </a>
                @if(auth()->user()->role === \App\Enums\UserRole::SUPERADMIN && !$sppPayment->isVoided())
                    <button type="button" class="btn-danger" :disabled="submitting" @click="$dispatch('open-modal',{name:'void-payment',form:'void-payment-form'})">Batalkan Pembayaran</button>
                @endif
                @if($sppPayment->canBePrinted())<a class="btn-primary" href="{{ route('admin.spp-payments.receipt',$sppPayment) }}">Unduh Kwitansi PDF</a>@endif
            </x-slot:actions>
        </x-page-header>
@include('admin.content.errors')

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
                        <p class="mt-1 font-semibold break-words">
                            Alasan Pembatalan: "{{ $sppPayment->void_reason }}"
                        </p>
                        <p class="mt-1 text-[11px] text-muted">
                            Tagihan yang terkait saat pembatalan dikembalikan menjadi belum lunas. Tagihan dapat dilunasi kembali melalui pembayaran baru.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- KOLOM KIRI (2/3): RINCIAN TRANSAKSI & BULAN DIBAYAR -->
            <div class="lg:col-span-2 min-w-0 space-y-6">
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

                    @if($sppPayment->isVoided())
                        <p class="rounded-xl bg-surface p-4 text-sm text-muted">Rincian bulan pembayaran lama tidak tersedia setelah pembatalan karena hubungan tagihan ke pembayaran telah dilepas. Nomor kwitansi, total, tanggal, petugas, dan bukti pembayaran historis tetap tercatat.</p><p class="mt-4 font-semibold">Total pembayaran historis: Rp {{ number_format($sppPayment->total_amount,0,',','.') }}</p>
                    @else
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



                    @endif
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
                            <span class="text-muted block">Kelas Saat Ini:</span>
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
                            <a href="{{ route('admin.spp-payments.proof', $sppPayment) }}" target="_blank" class="btn-outline w-full text-xs justify-center">
                                <x-icon name="download" class="size-3.5" />
                                <span>Unduh Bukti Transaksi</span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

    @if(auth()->user()->role === \App\Enums\UserRole::SUPERADMIN && !$sppPayment->isVoided())
        <x-confirm-modal name="void-payment" title="Batalkan Pembayaran?" confirmText="Ya, Batalkan Pembayaran">
            <p class="mb-4">Pembayaran {{ $sppPayment->receipt_number }} senilai Rp {{ number_format($sppPayment->total_amount,0,',','.') }} akan dibatalkan. Seluruh tagihan terkait kembali belum lunas.</p>
            <form id="void-payment-form" method="POST" action="{{ route('admin.spp-payments.void',$sppPayment) }}" @submit="if(submitting){$event.preventDefault()}else{submitting=true}">
                @csrf @method('PATCH')
                <x-form-field name="void_reason" label="Alasan Pembatalan" type="textarea" maxlength="500" rows="4" required aria-required="true" help="Wajib diisi, maksimal 500 karakter. Alasan tersimpan dalam riwayat transaksi." />
            </form>
        </x-confirm-modal>
    @endif
    </div>
</x-layouts.dashboard>
