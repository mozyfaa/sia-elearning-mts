<x-layouts.dashboard title="Dasbor Guru">
    <x-page-header title="Dasbor Guru & Wali Kelas" />
    <p class="mb-6 text-sm text-muted">Assalamu'alaikum, {{ auth()->user()->name }}. Pantau kelas ampuan Anda pada seluruh tahun ajaran.</p>
    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card icon="academic-cap" label="Kelas Ampuan" :value="$classrooms->count()" description="Termasuk penugasan tahun sebelumnya" />
        <x-stat-card icon="users" label="Seluruh Penghuni" :value="$totalStudents" description="Siswa aktif dan tidak aktif" />
        <x-stat-card icon="check-circle" label="Siswa Aktif" :value="$activeStudents" description="Status akademik aktif" />
        <x-stat-card icon="banknote" label="Tunggakan Kelas" :value="'Rp '.number_format($totalArrears,0,',','.')" description="Termasuk kewajiban siswa tidak aktif" />
    </div>
    <section>
        <h2 class="mb-4 text-lg font-bold">Kelas Binaan Anda</h2>
        <div class="grid gap-5 lg:grid-cols-2">
        @forelse($classrooms as $classroom)
            @php($debt=$arrears->get($classroom->id))
            <article class="card min-w-0">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h3 class="text-xl font-bold text-primary">{{ $classroom->name }}</h3><span class="badge-info">{{ $classroom->academicYear->name }}{{ $classroom->academicYear->is_active?' · Aktif':' · Historis' }}</span></div>
                <dl class="grid grid-cols-2 gap-4 text-sm">
                    <div><dt class="text-muted">Penghuni / kapasitas</dt><dd class="mt-1 font-bold">{{ $classroom->students_count }} / {{ $classroom->capacity }}</dd></div>
                    <div><dt class="text-muted">Siswa aktif</dt><dd class="mt-1 font-bold">{{ $classroom->active_count }}</dd></div>
                    <div><dt class="text-muted">Siswa menunggak</dt><dd class="mt-1 font-bold">{{ $debt?->student_count ?? 0 }}</dd></div>
                    <div><dt class="text-muted">Tagihan menunggak</dt><dd class="mt-1 font-bold">{{ $debt?->bill_count ?? 0 }}</dd></div>
                </dl>
                <p class="my-4 font-bold text-primary">Rp {{ number_format($debt?->amount ?? 0,0,',','.') }}</p>
                <p class="help mb-4">Kelas memakai penempatan siswa saat ini. Tunggakan hanya tagihan yang telah lewat jatuh tempo.</p>
                <a href="{{ route('guru.classes.show',$classroom) }}" class="btn-outline">Lihat Siswa Aktif & SPP</a>
            </article>
        @empty <x-empty-state title="Belum ada kelas ampuan" description="Penugasan wali kelas Anda akan tampil di sini." /> @endforelse
        </div>
    </section>
</x-layouts.dashboard>
