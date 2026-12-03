<x-layouts.dashboard title="Riwayat Pembayaran SPP">
    <x-page-header
        title="Riwayat Pembayaran SPP"
        :breadcrumbs="['Keuangan SPP' => null, 'Pembayaran' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.spp-payments.create') }}" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                <span>Input Pembayaran Baru</span>
            </a>
        </x-slot:actions>
    </x-page-header>
@include('admin.content.errors')

    <!-- Filter Bar -->
    <div class="card mb-6">
        <form method="GET" action="{{ route('admin.spp-payments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label for="ui-search" class="label text-xs">Cari No. Kwitansi / Santri</label>
                <input id="ui-search" aria-label="Cari No. Kwitansi / Santri" type="text" name="search" value="{{ $search }}" placeholder="No. Kwitansi / Nama..." class="input text-xs">
            </div>

            <div>
                <label for="ui-method" class="label text-xs">Metode Pembayaran</label>
                <select id="ui-method" aria-label="Metode Pembayaran" name="method" class="input text-xs" onchange="this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()">
                    <option value="">Semua Metode</option>
                    <option value="cash" {{ $method === 'cash' ? 'selected' : '' }}>Tunai</option>
                    <option value="transfer" {{ $method === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                    <option value="qris" {{ $method === 'qris' ? 'selected' : '' }}>QRIS</option>
                </select>
            </div>

            <div>
                <label for="ui-status" class="label text-xs">Status Transaksi</label>
                <select id="ui-status" aria-label="Status Transaksi" name="status" class="input text-xs" onchange="this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="valid" {{ $status === 'valid' ? 'selected' : '' }}>Sah / Berhasil</option>
                    <option value="void" {{ $status === 'void' ? 'selected' : '' }}>Dibatalkan (Void)</option>
                </select>
            </div>

            <div>
                <label for="ui-start_date" class="label text-xs">Tanggal Mulai</label>
                <input id="ui-start_date" aria-label="Tanggal Mulai" type="date" name="start_date" value="{{ $startDate }}" class="input text-xs" onchange="this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()">
            </div>

            <div>
                <label for="ui-end_date" class="label text-xs">Tanggal Akhir</label>
                <div class="flex gap-2">
                    <input id="ui-end_date" aria-label="Tanggal Akhir" type="date" name="end_date" value="{{ $endDate }}" class="input text-xs" onchange="this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()">
                    @if($search || $method || $status || $startDate || $endDate)
                        <a href="{{ route('admin.spp-payments.index') }}" class="btn-ghost text-xs px-2.5" title="Reset filter">
                            <x-icon name="refresh" class="size-4" />
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    @if($payments->isEmpty())
        <x-empty-state
            icon="receipt"
            title="Belum Ada Transaksi Pembayaran"
            description="Belum ada riwayat transaksi pembayaran SPP yang tercatat sesuai filter."
            actionLabel="Input Pembayaran Baru"
            :actionUrl="route('admin.spp-payments.create')"
        />
    @else
        <div class="card p-0 overflow-hidden">
            <x-data-table :paginator="$payments">
                <thead>
                    <tr>
                        <th>No. Kwitansi</th>
                        <th>Tanggal</th>
                        <th>Santri & Kelas</th>
                        <th>Bulan Dibayar</th>
                        <th>Total Bayar</th>
                        <th>Metode</th>
                        <th>Petugas</th>
                        <th>Status</th>
                        <th class="w-24 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $payment)
                        <tr class="{{ $payment->isVoided() ? 'bg-danger-soft/20 opacity-75' : '' }}">
                            <td>
                                <div class="font-mono font-bold {{ $payment->isVoided() ? 'line-through text-danger' : 'text-primary' }}">
                                    {{ $payment->receipt_number }}
                                </div>
                            </td>
                            <td>
                                <div class="text-xs text-ink">{{ $payment->paid_at ? $payment->paid_at->format('d/m/Y') : '-' }}</div>
                            </td>
                            <td>
                                <div class="font-bold text-ink text-xs">{{ $payment->student->full_name }}</div>
                                <div class="text-[11px] text-muted">Kelas {{ $payment->student->classroom->name ?? '-' }} &bull; NIS: {{ $payment->student->nis }}</div>
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-1 max-w-xs">
                                    @if($payment->isVoided())<span class="text-muted text-xs">Rincian bulan lama tidak tersedia setelah pembatalan.</span>@endif
                                    @foreach($payment->bills as $b)
                                        <span class="inline-block bg-surface px-1.5 py-0.5 rounded text-[10px] font-medium border border-line">
                                            {{ substr($b->month_name, 0, 3) }} '{{ substr($b->year, -2) }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <div class="font-mono font-bold text-xs text-ink">
                                    Rp {{ number_format($payment->total_amount, 0, ',', '.') }}
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-info text-[10px] uppercase font-bold">{{ $payment->method->label() }}</span>
                            </td>
                            <td class="text-xs text-muted">
                                {{ $payment->receiver->name ?? '-' }}
                            </td>
                            <td>
                                @if($payment->isVoided())
                                    <span class="badge badge-danger text-[10px]">Dibatalkan</span>
                                @else
                                    <span class="badge badge-success text-[10px]">Sah</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.spp-payments.show', $payment) }}" class="btn-ghost p-1.5 text-muted hover:text-primary" title="Detail">
                                        <x-icon name="eye" class="size-4" />
                                    </a>
                                    @if($payment->canBePrinted())

                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        </div>
    @endif
</x-layouts.dashboard>
