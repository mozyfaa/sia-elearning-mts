<x-layouts.dashboard title="Dasbor Guru">
    <x-page-header
        title="Dasbor Guru & Wali Kelas"
        :subtitle="'Assalamu\'alaikum, '.auth()->user()->name.'. Pantau kelas ampuan Anda pada seluruh tahun ajaran.'"
    />
    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card icon="academic-cap" color="primary" label="Kelas Ampuan" :value="number_format($classrooms->count(),0,',','.')" description="Termasuk penugasan tahun sebelumnya" />
        <x-stat-card icon="users" color="info" label="Seluruh Penghuni" :value="number_format($totalStudents,0,',','.')" description="Siswa aktif dan tidak aktif" />
        <x-stat-card icon="check-circle" color="primary" label="Siswa Aktif" :value="number_format($activeStudents,0,',','.')" description="Status akademik aktif" />
        <x-stat-card icon="banknote" :color="$totalArrears > 0 ? 'danger' : 'primary'" :badge="$totalArrears > 0 ? 'Perlu Pantauan' : 'Nihil'" label="Tunggakan Kelas" :value="'Rp '.number_format($totalArrears,0,',','.')" description="Termasuk kewajiban siswa tidak aktif" />
    </div>
    <section>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-bold text-ink">Kelas Binaan Anda</h2>
            <span class="badge-info tabular-nums">{{ $classrooms->count() }} kelas</span>
        </div>
        <div class="grid gap-5 lg:grid-cols-2">
        @forelse($classrooms as $classroom)
            @php
                $debt = $arrears->get($classroom->id);
                $debtAmount = (int) ($debt?->amount ?? 0);
                $capacity = max(0, (int) $classroom->capacity);
                $occupancyPercent = $capacity > 0 ? min(100, (int) round(($classroom->students_count / $capacity) * 100)) : 0;
                $isOverCapacity = $capacity > 0 && $classroom->students_count > $capacity;
                $barColor = $isOverCapacity ? 'bg-danger' : ($occupancyPercent >= 90 ? 'bg-accent' : 'bg-primary');
            @endphp
            <article class="card flex min-w-0 flex-col justify-between gap-4">
                <div>
                    <div class="mb-4 flex flex-wrap items-start justify-between gap-3 border-b border-line pb-3.5">
                        <div>
                            <h3 class="text-xl font-extrabold tracking-tight text-primary-dark">{{ $classroom->name }}</h3>
                            <p class="mt-0.5 text-xs text-muted">Tingkat {{ $classroom->grade_level }}</p>
                        </div>
                        <span class="{{ $classroom->academicYear->is_active ? 'badge-success' : 'badge-info' }}">{{ $classroom->academicYear->name }}{{ $classroom->academicYear->is_active ? ' · Aktif' : ' · Historis' }}</span>
                    </div>

                    <div class="mb-4">
                        <div class="mb-1.5 flex items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-muted">Keterisian Rombel</span>
                            <span class="font-bold tabular-nums {{ $isOverCapacity ? 'text-danger' : 'text-ink' }}">{{ $classroom->students_count }} / {{ $classroom->capacity }} ({{ $occupancyPercent }}%)</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-surface ring-1 ring-inset ring-line" role="progressbar" aria-label="Keterisian kelas {{ $classroom->name }}" aria-valuenow="{{ $occupancyPercent }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full transition-all {{ $barColor }}" style="width: {{ $occupancyPercent }}%"></div>
                        </div>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-xl border border-line/80 bg-surface px-3 py-2.5">
                            <dt class="text-xs text-muted">Penghuni / kapasitas</dt>
                            <dd class="mt-1 text-base font-bold tabular-nums text-ink">{{ $classroom->students_count }} / {{ $classroom->capacity }}</dd>
                        </div>
                        <div class="rounded-xl border border-line/80 bg-surface px-3 py-2.5">
                            <dt class="text-xs text-muted">Siswa aktif</dt>
                            <dd class="mt-1 text-base font-bold tabular-nums text-primary-dark">{{ $classroom->active_count }}</dd>
                        </div>
                        <div class="rounded-xl border border-line/80 bg-surface px-3 py-2.5">
                            <dt class="text-xs text-muted">Siswa menunggak</dt>
                            <dd class="mt-1 text-base font-bold tabular-nums {{ ($debt?->student_count ?? 0) > 0 ? 'text-danger' : 'text-ink' }}">{{ $debt?->student_count ?? 0 }}</dd>
                        </div>
                        <div class="rounded-xl border border-line/80 bg-surface px-3 py-2.5">
                            <dt class="text-xs text-muted">Tagihan menunggak</dt>
                            <dd class="mt-1 text-base font-bold tabular-nums {{ ($debt?->bill_count ?? 0) > 0 ? 'text-danger' : 'text-ink' }}">{{ $debt?->bill_count ?? 0 }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border px-3.5 py-3 {{ $debtAmount > 0 ? 'border-danger/20 bg-danger-soft' : 'border-primary/15 bg-secondary' }}">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide {{ $debtAmount > 0 ? 'text-danger' : 'text-primary-dark' }}">Total Tunggakan Kelas</p>
                            <p class="mt-0.5 text-lg font-extrabold tabular-nums {{ $debtAmount > 0 ? 'text-danger' : 'text-primary-dark' }}">Rp {{ number_format($debtAmount,0,',','.') }}</p>
                        </div>
                        <span class="{{ $debtAmount > 0 ? 'badge-danger bg-white ring-1 ring-danger/25' : 'badge-success bg-white ring-1 ring-primary/20' }}">{{ $debtAmount > 0 ? 'Lewat Jatuh Tempo' : 'Lancar' }}</span>
                    </div>
                    <p class="help mt-3 text-xs">Kelas memakai penempatan siswa saat ini. Tunggakan hanya tagihan yang telah lewat jatuh tempo.</p>
                </div>
                <a href="{{ route('guru.classes.show',$classroom) }}" class="btn-outline w-full sm:w-auto sm:self-start">
                    <span>Lihat Siswa Aktif &amp; SPP</span>
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </article>
        @empty
            <div class="lg:col-span-2"><x-empty-state icon="academic-cap" title="Belum ada kelas ampuan" description="Penugasan wali kelas Anda akan tampil di sini." /></div>
        @endforelse
        </div>
    </section>
</x-layouts.dashboard>
