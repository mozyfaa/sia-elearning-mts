<x-layouts.dashboard title="Laporan Rekap Pembayaran SPP">
    <x-page-header
        title="Laporan Rekap Pembayaran SPP"
        :breadcrumbs="['Laporan' => null, 'Rekap Pembayaran' => null]"
    >
        <x-slot:actions>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-primary">
                <x-icon name="arrow-down-tray" class="size-4" />
                <span>Export ke Excel (.xlsx)</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Filter Bar -->
    <div class="card mb-6">
        <form method="GET" action="{{ route('admin.reports.payments') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="form-label text-xs">Tanggal Mulai</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="form-input text-xs" onchange="this.form.submit()">
            </div>

            <div>
                <label class="form-label text-xs">Tanggal Akhir</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="form-input text-xs" onchange="this.form.submit()">
            </div>

            <div>
                <label class="form-label text-xs">Metode Pembayaran</label>
                <select name="method" class="form-input text-xs" onchange="this.form.submit()">
                    <option value="">Semua Metode</option>
                    <option value="cash" {{ $method === 'cash' ? 'selected' : '' }}>Tunai</option>
                    <option value="transfer" {{ $method === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                    <option value="qris" {{ $method === 'qris' ? 'selected' : '' }}>QRIS</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary text-xs w-full justify-center">
                    <x-icon name="funnel" class="size-4" />
                    <span>Filter Data</span>
                </button>
                @if($startDate || $endDate || $method)
                    <a href="{{ route('admin.reports.payments') }}" class="btn-ghost text-xs px-2.5" title="Reset filter">
                        <x-icon name="refresh" class="size-4" />
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Ringkasan Total Pemasukan -->
    <div class="mb-6 p-4 rounded-xl bg-secondary border border-emerald-300 flex items-center justify-between">
        <div>
            <span class="text-xs text-muted">Total Pembayaran Sah Terfilter:</span>
            <div class="text-2xl font-extrabold text-primary">Rp {{ number_format($totalAmount, 0, ',', '.') }}</div>
        </div>
        <div class="text-xs text-muted">
            Menampilkan data transaksi pembayaran SPP madrasah.
        </div>
    </div>

    @if($payments->isEmpty())
        <x-empty-state
            icon="document-text"
            title="Tidak Ada Data Pembayaran"
            description="Tidak ditemukan data transaksi pembayaran SPP sesuai filter yang dipilih."
        />
    @else
        <div class="card p-0 overflow-hidden">
            <x-data-table :paginator="$payments">
                <thead>
                    <tr>
                        <th>No. Kwitansi</th>
                        <th>Tanggal</th>
                        <th>Santri & Kelas</th>
                        <th>Bulan yang Dibayar</th>
                        <th>Total (Rp)</th>
                        <th>Metode</th>
                        <th>Petugas</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $p)
                        <tr class="{{ $p->isVoided() ? 'opacity-60 bg-danger-soft/20' : '' }}">
                            <td class="font-mono font-bold text-xs {{ $p->isVoided() ? 'line-through text-danger' : 'text-primary' }}">
                                {{ $p->receipt_number }}
                            </td>
                            <td class="text-xs">{{ $p->paid_at ? $p->paid_at->format('d/m/Y') : '-' }}</td>
                            <td>
                                <div class="font-bold text-ink text-xs">{{ $p->student->full_name }}</div>
                                <div class="text-[11px] text-muted">Kelas {{ $p->student->classroom->name ?? '-' }} &bull; NIS: {{ $p->student->nis }}</div>
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-1 max-w-xs">
                                    @foreach($p->bills as $b)
                                        <span class="inline-block bg-surface px-1.5 py-0.5 rounded text-[10px] border border-line">
                                            {{ $b->month_name }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="font-mono font-bold text-xs text-ink">
                                Rp {{ number_format($p->total_amount, 0, ',', '.') }}
                            </td>
                            <td>
                                <span class="badge badge-info text-[10px] uppercase font-bold">{{ $p->method->label() }}</span>
                            </td>
                            <td class="text-xs text-muted">{{ $p->receiver->name ?? '-' }}</td>
                            <td>
                                @if($p->isVoided())
                                    <span class="badge badge-danger text-[10px]">Void</span>
                                @else
                                    <span class="badge badge-success text-[10px]">Sah</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        </div>
    @endif
</x-layouts.dashboard>
