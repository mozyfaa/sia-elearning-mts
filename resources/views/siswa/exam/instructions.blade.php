<x-layouts.dashboard title="Petunjuk Tes">
    @include('admin.content.errors')
    <x-page-header title="Petunjuk Tes Seleksi" :breadcrumbs="['Tes Seleksi PPDB' => route('siswa.ppdb.exam.index'), 'Petunjuk' => null]" />
    <section class="card max-w-3xl space-y-5">
        <div><p class="text-muted text-sm">TES SELEKSI PPDB</p><h2 class="text-2xl font-bold break-words">{{ $assignment->version->package->name }}</h2><p class="mt-2">{{ $total }} soal · {{ $assignment->version->duration_minutes }} menit · satu kesempatan</p></div>
        <ol class="list-decimal pl-5 space-y-2 text-muted">
            <li>Jawaban disimpan selama ujian. Periksa status penyimpanan setiap jawaban.</li>
            <li>Waktu dihitung oleh server dan tidak dimulai ulang saat halaman dimuat ulang atau masuk kembali.</li>
            <li>Jawaban yang belum tersimpan dapat hilang ketika koneksi terganggu.</li>
            <li>Setelah dikirim, jawaban tidak dapat diubah.</li>
            <li>Ketika waktu habis, sistem menyelesaikan tes berdasarkan jawaban yang sudah tersimpan.</li>
        </ol>
        <form id="exam-start" method="POST" action="{{ route('siswa.ppdb.exam.start', $assignment) }}">@csrf<button type="button" class="btn-primary" x-data @click="$dispatch('open-modal', { name: 'start-exam', form: 'exam-start' })">Mulai Tes</button></form>
    </section>
    <x-confirm-modal name="start-exam" title="Mulai tes sekarang?" message="Waktu mulai dihitung segera setelah tes dimulai." variant="primary" />
</x-layouts.dashboard>
