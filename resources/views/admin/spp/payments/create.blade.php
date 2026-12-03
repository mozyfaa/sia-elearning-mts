<x-layouts.dashboard title="Input Pembayaran SPP">
    <x-page-header
        title="Input Pembayaran SPP Bulanan"
        :breadcrumbs="['Keuangan SPP' => null, 'Pembayaran' => route('admin.spp-payments.index'), 'Input Baru' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.spp-payments.index') }}" class="btn-outline">
                <x-icon name="arrow-left" class="size-4" />
                <span>Kembali</span>
            </a>
        </x-slot:actions>
    </x-page-header>
@include('admin.content.errors')

    <!-- LANGKAH 1: PILIH SANTRI -->
    <div class="card mb-6">
        <form method="GET" action="{{ route('admin.spp-payments.create') }}" class="flex flex-col sm:flex-row items-end gap-3">
            <div class="flex-1 w-full">
                <label for="ui-search" class="label text-xs font-bold text-ink">Langkah 1: Cari & Pilih Santri</label>
                <input id="ui-search" aria-label="Langkah 1: Cari & Pilih Santri" class="input mb-2" name="search" placeholder="Cari nama atau NIS" value="{{ request('search') }}"><button class="btn-outline mb-2">Cari Siswa</button><select id="ui-student_id" aria-label="Siswa untuk pembayaran" name="student_id" class="input text-xs" onchange="this.form.dispatchEvent(new Event('page-loader:submit', { bubbles: true })); this.form.submit()">
                    <option value="">-- Pilih Santri --</option>
                    @foreach($students as $st)
                        <option value="{{ $st->id }}" {{ $studentId == $st->id ? 'selected' : '' }}>
                            {{ $st->full_name }} (NIS: {{ $st->nis }}) - Kelas {{ $st->classroom->name ?? '-' }}
                        </option>
                    @endforeach
                </select>
            </div>
            @if($studentId)
                <a href="{{ route('admin.spp-payments.create') }}" class="btn-ghost text-xs">Ganti Santri</a>
            @endif
        </form>
    </div>

    @if($selectedStudent)
        <!-- Form Pembayaran Multi-Bulan (Alpine.js) -->
        <div
            x-data="{
                bills: {{ $unpaidBills->map(fn($b) => ['id' => $b->id, 'amount' => $b->amount])->toJson() }},
                selected: [],
                total: 0,
                calculateTotal() {
                    this.total = this.selected.reduce((sum, id) => {
                        let item = this.bills.find(b => b.id == id);
                        return sum + (item ? item.amount : 0);
                    }, 0);
                },
                toggleSelectAll(e) {
                    if (e.target.checked) {
                        this.selected = this.bills.map(b => b.id.toString());
                    } else {
                        this.selected = [];
                    }
                    this.calculateTotal();
                },
                formatRupiah(num) {
                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
                }
            }"
        >
            <form id="record-payment" method="POST" action="{{ route('admin.spp-payments.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- KOLOM KIRI (2/3): DAFTAR TAGIHAN BELUM LUNAS -->
                    <div class="lg:col-span-2 min-w-0 space-y-6">
                        <!-- Profil Singkat Santri -->
                        <div class="card bg-surface p-4 border border-line">
                            <div class="flex items-center gap-3">
                                <div class="size-11 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center text-sm">
                                    {{ substr($selectedStudent->full_name, 0, 2) }}
                                </div>
                                <div>
                                    <h4 class="font-bold text-ink text-sm">{{ $selectedStudent->full_name }}</h4>
                                    <p class="text-xs text-muted">
                                        NIS: <span class="font-mono font-bold text-ink">{{ $selectedStudent->nis }}</span> &bull;
                                        Kelas: <span class="font-bold text-primary">{{ $selectedStudent->classroom->name ?? '-' }}</span> &bull;
                                        Tahun Masuk: {{ $selectedStudent->entryAcademicYear->name ?? '-' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Daftar Tagihan Belum Lunas -->
                        <div class="card">
                            <div class="flex items-center justify-between pb-3 border-b border-line mb-4">
                                <div>
                                    <h3 class="font-bold text-sm text-ink flex items-center gap-2">
                                        <x-icon name="check-square" class="size-4 text-primary" />
                                        <span>Langkah 2: Pilih Bulan Tagihan yang Dibayar</span>
                                    </h3>
                                    <p class="text-sm text-muted mt-0.5">Centang satu atau beberapa bulan sekaligus untuk dibayar dalam 1 kwitansi.</p>
                                </div>

                                @if($unpaidBills->isNotEmpty())
                                    <label class="flex items-center gap-2 text-xs font-semibold text-ink cursor-pointer">
                                        <input type="checkbox" @change="toggleSelectAll($event)" class="rounded border-line text-primary focus:ring-primary size-4">
                                        <span>Pilih Semua</span>
                                    </label>
                                @endif
                            </div>

                            @if($unpaidBills->isEmpty())
                                <div class="p-6 text-center text-xs text-muted">
                                    <x-icon name="check-circle" class="size-8 text-primary mx-auto mb-2" />
                                    <p class="font-semibold text-ink">Tidak Ada Tagihan Belum Lunas</p>
                                    <p class="mt-1">Seluruh tagihan santri ini telah lunas dibayar.</p>
                                </div>
                            @else
                                <div class="space-y-2.5">
                                    @foreach($unpaidBills as $bill)
                                        <label class="payment-choice flex items-center justify-between p-3.5 rounded-xl border border-line bg-surface hover:bg-secondary transition-colors cursor-pointer">
                                            <div class="flex items-center gap-3">
                                                <input
                                                    type="checkbox"
                                                    name="bill_ids[]"
                                                    value="{{ $bill->id }}"
                                                    x-model="selected"
                                                    @change="calculateTotal()"
                                                    class="rounded border-line text-primary focus:ring-primary size-4"
                                                >
                                                <div>
                                                    <div class="font-bold text-ink text-xs">
                                                        SPP Bulan {{ $bill->month_name }} {{ $bill->year }}
                                                    </div>
                                                    <div class="text-sm text-muted">
                                                        Jatuh tempo: {{ $bill->due_date ? $bill->due_date->format('d/m/Y') : '-' }}
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-3">
                                                @if($bill->computed_status === 'overdue')
                                                    <span class="badge badge-danger text-xs">Menunggak</span>
                                                @endif
                                                <span class="font-mono font-bold text-ink text-sm">
                                                    Rp {{ number_format($bill->amount, 0, ',', '.') }}
                                                </span>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            @endif

                            @error('bill_ids')
                                <p class="error-text text-xs mt-2">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- KOLOM KANAN (1/3): PANEL PEMBAYARAN STICKY -->
                    <div class="space-y-6">
                        <div class="payment-summary card sticky top-20 shadow-md">
                            <h3 class="font-bold text-sm text-ink pb-3 border-b border-line mb-4 flex items-center gap-2">
                                <x-icon name="wallet" class="size-4 text-primary" />
                                <span>Langkah 3: Rincian Pembayaran</span>
                            </h3>

                            <div class="p-3.5 rounded-xl bg-secondary mb-4">
                                <div class="text-xs text-muted">Jumlah Bulan Dipilih:</div>
                                <div class="text-lg font-bold text-ink" x-text="selected.length + ' Bulan'">0 Bulan</div>
                                <div class="text-xs text-muted mt-2">Total Pembayaran:</div>
                                <div class="text-2xl font-extrabold text-primary" x-text="formatRupiah(total)">Rp 0</div>
                            </div>

                            <div class="space-y-4 text-xs">
                                <!-- Metode Bayar Radio Cards -->
                                <div>
                                    <label class="label font-bold text-ink">Metode Pembayaran <span class="text-danger">*</span></label>
                                    <div class="grid grid-cols-3 gap-2 mt-1">
                                        <label class="border border-line rounded-lg p-2.5 text-center cursor-pointer hover:border-primary transition-colors flex flex-col items-center">
                                            <input type="radio" name="method" value="cash" checked class="text-primary focus:ring-primary size-3 mb-1">
                                            <span class="font-bold text-sm text-ink">Tunai</span>
                                        </label>
                                        <label class="border border-line rounded-lg p-2.5 text-center cursor-pointer hover:border-primary transition-colors flex flex-col items-center">
                                            <input type="radio" name="method" value="transfer" class="text-primary focus:ring-primary size-3 mb-1">
                                            <span class="font-bold text-sm text-ink">Transfer</span>
                                        </label>
                                        <label class="border border-line rounded-lg p-2.5 text-center cursor-pointer hover:border-primary transition-colors flex flex-col items-center">
                                            <input type="radio" name="method" value="qris" class="text-primary focus:ring-primary size-3 mb-1">
                                            <span class="font-bold text-sm text-ink">QRIS</span>
                                        </label>
                                    </div>
                                    @error('method') <p class="error-text text-xs mt-1">{{ $message }}</p> @enderror
                                </div>

                                <!-- Tanggal Bayar -->
                                <div>
                                    <label for="ui-paid_at" class="label font-bold text-ink">Tanggal Pembayaran <span class="text-danger">*</span></label>
                                    <input id="ui-paid_at" aria-label="Tanggal Pembayaran" type="date" name="paid_at" value="{{ old('paid_at', date('Y-m-d')) }}" class="input text-xs" required>
                                    @error('paid_at') <p class="error-text text-xs mt-1">{{ $message }}</p> @enderror
                                </div>

                                <!-- Bukti Pembayaran Opsional -->
                                <div>
                                    <label for="ui-proof_file" class="label font-bold text-ink">Bukti Transaksi (Opsional)</label>
                                    <input id="ui-proof_file" aria-label="Bukti Transaksi (Opsional)" type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf" class="input text-xs">
                                    <p class="text-xs text-muted mt-0.5">JPG, PNG, atau PDF. Maksimal 2 MB.</p>
                                    @error('proof_file') <p class="error-text text-xs mt-1">{{ $message }}</p> @enderror
                                </div>

                                <!-- Catatan Opsional -->
                                <div>
                                    <label for="ui-note" class="label font-bold text-ink">Catatan Kasir (Opsional)</label>
                                    <textarea id="ui-note" aria-label="Catatan Kasir (Opsional)" name="note" rows="2" class="input text-xs" placeholder="Keterangan tambahan...">{{ old('note') }}</textarea>
                                </div>
                            </div>

                            <div class="mt-6 pt-4 border-t border-line">
                                <button
                                    type="button"
                                    @click="$dispatch('open-modal',{name:'record-payment',form:'record-payment'})"
                                    :disabled="selected.length === 0"
                                    class="btn-primary w-full justify-center py-2.5 text-sm font-bold disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <x-icon name="check" class="size-4" />
                                    <span>Simpan Pembayaran</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    @endif
<x-confirm-modal name="record-payment" title="Simpan pembayaran?" message="Seluruh bulan yang dipilih akan dilunasi sesuai total tagihan." variant="primary" confirmText="Ya, Simpan Pembayaran" /></x-layouts.dashboard>
