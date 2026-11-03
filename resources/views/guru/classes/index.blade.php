<x-layouts.dashboard title="Kelas Binaan Saya">
    <x-page-header
        title="Rombongan Belajar (Wali Kelas)"
        :breadcrumbs="['Wali Kelas' => null, 'Kelas Saya' => null]"
    />

    @if($classrooms->isEmpty())
        <x-empty-state
            icon="users"
            title="Tidak Ada Kelas yang Diampu"
            description="Anda saat ini belum ditugaskan sebagai wali kelas pada tahun ajaran aktif."
        />
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($classrooms as $classroom)
                @php
                    $activeStudents = $classroom->students;
                    $totalStudents = $activeStudents->count();
                    $overdueStudentsCount = $activeStudents->filter(function($st) {
                        return $st->sppBills->contains(fn($b) => $b->computed_status === 'overdue');
                    })->count();
                @endphp
                <div class="card flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-3 border-b border-line mb-3">
                            <span class="badge badge-info">Tingkat {{ $classroom->grade_level }}</span>
                            <span class="text-xs text-muted">{{ $classroom->academicYear->name }}</span>
                        </div>

                        <h3 class="text-lg font-bold text-ink">Kelas {{ $classroom->name }}</h3>
                        <p class="text-xs text-muted mt-1">Kapasitas: {{ $totalStudents }} / {{ $classroom->capacity }} Santri</p>

                        <div class="grid grid-cols-2 gap-3 mt-4 pt-3 border-t border-line text-xs">
                            <div class="p-2.5 rounded-lg bg-surface">
                                <span class="text-muted block text-[11px]">Total Santri:</span>
                                <strong class="text-ink text-sm">{{ $totalStudents }} Santri</strong>
                            </div>
                            <div class="p-2.5 rounded-lg bg-danger-soft text-danger">
                                <span class="text-danger/80 block text-[11px]">Ada Tunggakan:</span>
                                <strong class="text-sm font-bold">{{ $overdueStudentsCount }} Santri</strong>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-3 border-t border-line">
                        <a href="{{ route('guru.classes.show', $classroom) }}" class="btn-primary w-full justify-center text-xs">
                            <span>Buka Daftar Santri & Status SPP</span>
                            <x-icon name="chevron-right" class="size-3.5" />
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.dashboard>
