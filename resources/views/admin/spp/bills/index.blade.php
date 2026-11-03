<x-layouts.dashboard title="Daftar Tagihan SPP Bulanan">
    <div x-data="{ massModalOpen: false, manualModalOpen: false }">
        <x-page-header
            title="Tagihan SPP Bulanan Santri"
            :breadcrumbs="['Keuangan SPP' => null, 'Tagihan' => null]"
        >
            <x-slot:actions>
                <button type="button" @click="massModalOpen = true" class="btn-secondary">
                    <x-icon name="sparkles" class="size-4" />
                    <span>Generate Tagihan Massal</span>
                </button>
                <a href="{{ route('admin.spp-payments.create') }}" class="btn-primary">
                    <x-icon name="plus" class="size-4" />
                    <span>Input Pembayaran SPP</span>
                </a>
            </x-slot:actions>
        </x-page-header>

        <!-- Ringkasan Statistik SPP -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <x-stat-card
                icon="credit-card"
                label="Total Seluruh Tagihan"
                :value="'Rp ' . number_format($totalBills, 0, ',', '.')"
                color="info"
            />
            <x-stat-card
                icon="check-circle"
                label="Total Pembayaran Masuk"
                :value="'Rp ' . number_format($totalPaid, 0, ',', '.')"
                color="primary"
            />
            <x-stat-card
                icon="alert-circle"
                label="Total Tunggakan Jatuh Tempo"
                :value="'Rp ' . number_format($totalOverdue, 0, ',', '.')"
                color="danger"
            />
        </div>

        <!-- Filter Bar -->
        <div class="card mb-6">
            <form method="GET" action="{{ route('admin.spp-bills.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label class="form-label text-xs">Cari Santri / NIS</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Nama / NIS..." class="form-input text-xs">
                </div>

                <div>
                    <label class="form-label text-xs">Tahun Ajaran</label>
                    <select name="academic_year_id" class="form-input text-xs" onchange="this.form.submit()">
                        @foreach($academicYears as $year)
                            <option value="{{ $year->id }}" {{ $selectedYearId == $year->id ? 'selected' : '' }}>
                                {{ $year->name }} {{ $year->is_active ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label text-xs">Kelas</label>
                    <select name="classroom_id" class="form-input text-xs" onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        @foreach($classrooms as $cls)
                            <option value="{{ $cls->id }}" {{ $classroomId == $cls->id ? 'selected' : '' }}>
                                Kelas {{ $cls->name }} (Tingkat {{ $cls->grade_level }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label text-xs">Bulan</label>
                    <select name="month" class="form-input text-xs" onchange="this.form.submit()">
                        <option value="">Semua Bulan</option>
                        @for($m = 1; $m <= 12; $m++)
                            @php
                                $mNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
                            @endphp
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ $mNames[$m] }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="form-label text-xs">Status Tagihan</label>
                    <div class="flex gap-2">
                        <select name="status" class="form-input text-xs" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Lunas</option>
                            <option value="unpaid" {{ $status === 'unpaid' ? 'selected' : '' }}>Belum Lunas</option>
                            <option value="overdue" {{ $status === 'overdue' ? 'selected' : '' }}>Menunggak</option>
                        </select>
                        @if($search || $classroomId || $month || $status)
                            <a href="{{ route('admin.spp-bills.index', ['academic_year_id' => $selectedYearId]) }}" class="btn-ghost text-xs px-2.5" title="Reset filter">
                                <x-icon name="refresh" class="size-4" />
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        @if($bills->isEmpty())
            <x-empty-state
                icon="credit-card"
                title="Tidak Ada Tagihan SPP"
                description="Belum ada data tagihan yang sesuai dengan kriteria pencarian Anda. Anda dapat men-generate tagihan massal untuk santri aktif."
            />
        @else
            <div class="card p-0 overflow-hidden">
                <x-data-table :paginator="$bills">
                    <thead>
                        <tr>
                            <th>Santri</th>
                            <th>Kelas</th>
                            <th>Bulan & Tahun</th>
                            <th>Jatuh Tempo</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th class="w-24 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bills as $bill)
                            <tr>
                                <td>
                                    <div class="font-bold text-ink text-sm">{{ $bill->student->full_name }}</div>
                                    <div class="text-xs text-muted font-mono">NIS: {{ $bill->student->nis }}</div>
                                </td>
                                <td>
                                    <span class="badge badge-info">Kelas {{ $bill->student->classroom->name ?? '-' }}</span>
                                </td>
                                <td>
                                    <div class="font-bold text-ink">{{ $bill->month_name }}</div>
                                    <div class="text-[11px] text-muted">{{ $bill->year }}</div>
                                </td>
                                <td>
                                    <div class="text-xs {{ $bill->computed_status === 'overdue' ? 'text-danger font-semibold' : 'text-muted' }}">
                                        {{ $bill->due_date ? $bill->due_date->format('d/m/Y') : '-' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="font-mono font-bold text-ink text-xs">
                                        Rp {{ number_format($bill->amount, 0, ',', '.') }}
                                    </div>
                                </td>
                                <td>
                                    <x-status-badge :status="$bill->computed_status" type="spp" />
                                </td>
                                <td class="text-right">
                                    @if($bill->status === 'paid' && $bill->payment)
                                        <a href="{{ route('admin.spp-payments.show', $bill->payment) }}" class="btn-ghost text-primary text-xs py-1 px-2 font-medium" title="Lihat Pembayaran">
                                            <span>Kwitansi</span>
                                            <x-icon name="chevron-right" class="size-3.5" />
                                        </a>
                                    @else
                                        <a href="{{ route('admin.spp-payments.create', ['student_id' => $bill->student_id]) }}" class="btn-primary text-xs py-1 px-2.5 font-medium" title="Bayar SPP">
                                            <span>Bayar</span>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-data-table>
            </div>
        @endif

        <!-- MODAL GENERATE MASSAL -->
        <div
            x-show="massModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink/50"
            @keydown.escape.window="massModalOpen = false"
        >
            <div class="card max-w-md w-full bg-white p-6 shadow-xl" @click.outside="massModalOpen = false">
                <h3 class="text-base font-bold text-ink mb-2 flex items-center gap-2">
                    <x-icon name="sparkles" class="size-5 text-primary" />
                    <span>Generate Tagihan SPP Massal</span>
                </h3>
                <p class="text-xs text-muted mb-4 leading-relaxed">
                    Sistem akan secara otomatis membuat tagihan 12 bulan (Juli s.d. Juni) untuk seluruh santri aktif secara <strong>idempoten</strong> (tagihan yang sudah ada tidak akan digandakan).
                </p>

                <form method="POST" action="{{ route('admin.spp-bills.generate-mass') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="form-label text-xs">Tahun Ajaran Target <span class="text-danger">*</span></label>
                        <select name="academic_year_id" class="form-input text-xs" required>
                            @foreach($academicYears as $year)
                                <option value="{{ $year->id }}" {{ $selectedYearId == $year->id ? 'selected' : '' }}>
                                    {{ $year->name }} {{ $year->is_active ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label text-xs">Target Kelas (Opsional)</label>
                        <select name="classroom_id" class="form-input text-xs">
                            <option value="">Semua Kelas Aktif</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}">Kelas {{ $cls->name }} (Tingkat {{ $cls->grade_level }})</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-muted mt-1">Kosongkan jika ingin membuat tagihan untuk semua rombel.</p>
                    </div>

                    <div class="pt-3 border-t border-line flex items-center justify-end gap-2">
                        <button type="button" @click="massModalOpen = false" class="btn-ghost text-xs">Batal</button>
                        <button type="submit" class="btn-primary text-xs">
                            <x-icon name="check" class="size-4" />
                            <span>Mulai Proses Generate</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.dashboard>
