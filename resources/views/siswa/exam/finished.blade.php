<x-layouts.dashboard title="Tes Selesai">
    <x-page-header title="Tes Seleksi Selesai" :breadcrumbs="['Tes Seleksi PPDB' => route('siswa.ppdb.exam.index'), 'Selesai' => null]" />
    <section class="card max-w-3xl space-y-4">
        <span class="badge-success">Selesai</span>
        <h2 class="text-2xl font-bold break-words">{{ $assignment->version->package->name }}</h2>
        <p>Tes seleksi Anda telah selesai. Hasil tes akan diproses oleh pihak madrasah.</p>
        <p class="text-muted">{{ $attempt->status === \App\Enums\PpdbExamAttemptStatus::EXPIRED ? 'Waktu pengerjaan telah habis.' : 'Jawaban telah dikirim.' }} Waktu selesai: {{ $attempt->submitted_at?->format('d/m/Y H:i') }}. Jawaban tidak dapat diubah.</p>
        <a class="btn-outline" href="{{ route('siswa.ppdb.exam.index') }}">Kembali ke Tes Seleksi</a>
    </section>
</x-layouts.dashboard>
