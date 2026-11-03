<x-layouts.dashboard title="Laporan Daftar Tunggakan SPP">
    <x-page-header
        title="Laporan Daftar Tunggakan SPP per Kelas"
        :breadcrumbs="['Laporan' => null, 'Daftar Tunggakan' => null]"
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
        <form method="GET" action="{{ route('admin.reports.arrears') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="form-label text-xs">Tahun Ajaran</label>
                <select name="academic_year_id" class="form-input text-xs" onchange="this.form.submit()">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" {{ $selectedYearId == $ay->id ? 'selected' : '' }}>
                            {{ $ay->name }} {{ $ay->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label text-xs">Pilih Kelas</label>
                <select name="classroom_id" class="form-input text-xs" onchange="this.form.submit()">
                    <option value="">Semua Kelas</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" {{ $classroomId == $cls->id ? 'selected' : '' }}>
                            Kelas {{ $cls->name }} (Tingkat {{ $cls->grade_level }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary text-xs w-full justify-center">
                    <x-icon name="funnel" class="size-4" />
                    <span>Terapkan Filter</span>
                </button>
                @if($classroomId)
                    <a href="{{ route('admin.reports.arrears', ['academic_year_id' => $selectedYearId]) }}" class="btn-ghost text-xs px-2.5" title="Reset filter">
                        <x-icon name="refresh" class="size-4" />
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Ringkasan Total Tunggakan -->
    <div class="mb-6 p-4 rounded-xl bg-danger-soft border border-danger/30 flex items-center justify-between text-danger">
        <div>
            <span class="text-xs text-danger/80">Total Akumulasi Tunggakan Terfilter:</span>
            <div class="text-2xl font-extrabold text-danger">Rp {{ number_format($totalOverdueAmount, 0, ',', '.') }}</div>
        </div>
        <div class="text-xs font-semibold">
            {{ $students->count() }} Santri memiliki tagihan jatuh tempo yang belum lunas.
        </div>
    </div>

    @if($students->isEmpty())
        <x-empty-state
            icon="check-circle"
            title="Tidak Ada Tunggakan"
            description="Alhamdulillah, tidak ada santri yang memiliki tunggakan SPP jatuh tempo pada kriteria filter ini."
        />
    @else
        <div class="card p-0 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-surface-alt text-muted uppercase border-b border-line">
                        <tr>
                            <th class="py-3 px-4">Santri</th>
                            <th class="py-3 px-4">Kelas</th>
                            <th class="py-3 px-4 text-center">Bulan Menunggak</th>
                            <th class="py-3 px-4">Rincian Bulan</th>
                            <th class="py-3 px-4 text-right">Total Tunggakan</th>
                            <th class="py-3 px-4">Kontak Orang Tua</th>
                            <th class="py-3 px-4 text-right w-20">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($students as $st)
                            @php
                                $overdueBills = $st->sppBills;
                                $overdueSum = $overdueBills->sum('amount');
                            @endphp
                            <tr class="hover:bg-surface-alt/50">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-ink text-sm">{{ $st->full_name }}</div>
                                    <div class="text-[11px] text-muted font-mono">NIS: {{ $st->nis }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="badge badge-info">Kelas {{ $st->classroom->name ?? '-' }}</span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="badge badge-danger font-bold">{{ $overdueBills->count() }} Bulan</span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex flex-wrap gap-1 max-w-xs">
                                        @foreach($overdueBills as $ob)
                                            <span class="inline-block bg-danger-soft text-danger px-1.5 py-0.5 rounded text-[10px] font-bold border border-danger/20">
                                                {{ substr($ob->month_name, 0, 3) }} '{{ substr($ob->year, -2) }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-danger text-sm">
                                    Rp {{ number_format($overdueSum, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-ink">{{ $st->parent_name ?? '-' }}</div>
                                    @if($st->parent_phone)
                                        <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^\d]/', '', $st->parent_phone)) }}" target="_blank" class="text-primary hover:underline font-mono text-[11px]">
                                            {{ $st->parent_phone }}
                                        </a>
                                    @else
                                        <span class="text-muted text-[11px]">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('admin.spp-payments.create', ['student_id' => $st->id]) }}" class="btn-primary py-1 px-2.5 text-xs" title="Bayar">
                                        <span>Bayar</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-layouts.dashboard>
