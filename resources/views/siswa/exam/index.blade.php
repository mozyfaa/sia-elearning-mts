<x-layouts.dashboard title="Tes Seleksi PPDB">
    <x-page-header title="Tes Seleksi PPDB" :breadcrumbs="['Tes Seleksi PPDB' => null]" />
    <div class="space-y-4 max-w-4xl">
        @if (! $ready)
            <div class="card">Tes seleksi belum tersedia. Silakan menunggu informasi dari pihak madrasah.</div>
        @else
        @forelse($assignments as $assignment)
            <section class="card space-y-3">
                <h2 class="text-xl font-bold break-words">{{ $assignment->version->package->name }}</h2>
                <p class="text-muted">{{ $assignment->version->questions()->count() }} soal · {{ $assignment->version->duration_minutes }} menit</p>
                @if($assignment->attempt)
                    @if($assignment->attempt->status === \App\Enums\PpdbExamAttemptStatus::IN_PROGRESS)
                        <p>Ujian sedang berlangsung.</p><a class="btn-primary" href="{{ route('siswa.ppdb.exam.work', $assignment) }}">Lanjutkan Tes</a>
                    @else
                        <p>Ujian selesai.</p><a class="btn-outline" href="{{ route('siswa.ppdb.exam.finished', $assignment) }}">Lihat Konfirmasi</a>
                    @endif
                @elseif($service->eligible($assignment))
                    <p>Tes tersedia untuk dikerjakan.</p><a class="btn-primary" href="{{ route('siswa.ppdb.exam.instructions', $assignment) }}">Baca Petunjuk</a>
                @else
                    <p>Tes seleksi belum tersedia untuk pendaftaran Anda. Silakan menunggu informasi dari pihak madrasah.</p>
                @endif
            </section>
        @empty
            <div class="card">Tes seleksi belum tersedia untuk pendaftaran Anda. Silakan menunggu informasi dari pihak madrasah.</div>
        @endforelse
        @endif
    </div>
</x-layouts.dashboard>
