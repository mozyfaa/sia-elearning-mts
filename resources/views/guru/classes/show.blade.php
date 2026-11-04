<x-layouts.dashboard title="Santri Kelas {{ $classroom->name }}">
    <x-page-header
        title="Daftar Santri & Status SPP Kelas {{ $classroom->name }}"
        :breadcrumbs="['Wali Kelas' => route('guru.classes.index'), 'Kelas ' . $classroom->name => null]"
    >
        <x-slot:actions>
            <a href="{{ route('guru.classes.index') }}" class="btn-outline">
                <x-icon name="arrow-left" class="size-4" />
                <span>Kembali ke Kelas</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @php
        $students = $classroom->students;
        $totalStudents = $students->count();

        $currentMonthPaidCount = $students->filter(function($st) use ($currentMonth, $currentYear) {
            $bill = $st->sppBills->first(fn($b) => $b->month == $currentMonth && $b->year == $currentYear);
            return $bill && $bill->status === \App\Enums\SppBillStatus::PAID;
        })->count();

        $studentsWithOverdue = $students->filter(function($st) {
            return $st->sppBills->contains(fn($b) => $b->computed_status === 'overdue');
        })->count();
    @endphp

    <!-- Statistik Kelas -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <x-stat-card
            icon="users"
            label="Siswa Aktif"
            :value="$totalStudents . ' Santri'"
            color="info"
        />
        <x-stat-card
            icon="check-circle"
            label="Lunas Bulan Berjalan"
            :value="$currentMonthPaidCount . ' Santri'"
            color="primary"
        />
        <x-stat-card
            icon="alert-circle"
            label="Santri Memiliki Tunggakan"
            :value="$studentsWithOverdue . ' Santri'"
            color="danger"
        />
    </div>

    <!-- TABEL SANTRI & STATUS SPP (READ-ONLY) -->
    <div class="card p-0 overflow-hidden">
        <div class="p-4 border-b border-line bg-surface-alt flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
            <div>
                <span class="font-bold text-ink">Pemantauan SPP Bulanan Santri</span>
                <p class="text-muted text-[11px] mt-0.5">Status bulan berjalan dan riwayat tagihan per siswa.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-emerald-500"></span> Lunas</span>
                <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-amber-500"></span> Belum Lunas</span>
                <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-rose-500"></span> Menunggak</span>
            </div>
        </div>

        @if($students->isEmpty())
            <div class="p-8 text-center text-xs text-muted">
                Belum ada santri aktif di kelas ini.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-surface text-muted uppercase border-b border-line">
                        <tr>
                            <th class="py-3 px-4">Santri</th>
                            <th class="py-3 px-4 text-center">Bulan Ini</th>
                            <th class="py-3 px-4 text-center">Menunggak</th>
                            <th class="py-3 px-4">Riwayat SPP per Tahun Ajaran</th>
                            <th class="py-3 px-4 text-right w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($students as $st)
                            @php
                                $curBill = $st->sppBills->first(fn($b) => $b->month == $currentMonth && $b->year == $currentYear);
                                $overdueCount = $st->sppBills->filter(fn($b) => $b->computed_status === 'overdue')->count();
                            @endphp
                            <tr class="hover:bg-surface-alt/50">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-ink text-sm">{{ $st->full_name }}</div>
                                    <div class="text-[11px] text-muted font-mono">NIS: {{ $st->nis }}</div>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($curBill)
                                        <x-status-badge :status="$curBill->computed_status" type="spp" />
                                    @else
                                        <span class="text-muted text-[11px]">Belum tersedia</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($overdueCount > 0)
                                        <span class="badge badge-danger text-[10px]">{{ $overdueCount }} Bulan</span>
                                    @else
                                        <span class="badge badge-success text-[10px]">Nihil</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <!-- 12 BULAN CHIPS SESUAI BAGIAN 8.4 DESIGN.MD -->
                                    <div class="flex flex-wrap items-center gap-1 max-w-sm">
                                        @foreach($st->sppBills as $b)
                                            @php
                                                $chipColor = match($b->computed_status) {
                                                    'paid' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                                                    'overdue' => 'bg-rose-100 text-rose-800 border-rose-300 font-bold',
                                                    default => 'bg-amber-50 text-amber-800 border-amber-200',
                                                };
                                            @endphp
                                            <span
                                                class="inline-block px-1.5 py-0.5 rounded text-[10px] border {{ $chipColor }}"
                                                title="Bulan {{ $b->month_name }} {{ $b->year }}: {{ $b->status_label }}"
                                            >
                                                {{ substr($b->month_name, 0, 3) }} {{ $b->year }} · {{ $b->academicYear->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('guru.classes.student-detail', [$classroom, $st]) }}" class="btn-outline py-1 px-2.5 text-xs">
                                        <span>Rincian</span>
                                        <x-icon name="chevron-right" class="size-3" />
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
