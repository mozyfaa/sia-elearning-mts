<x-layouts.dashboard title="Penugasan dan Hasil Tes">
    @include('admin.content.errors')
    <x-page-header title="Penugasan dan Hasil Tes Seleksi" :breadcrumbs="['Tes Seleksi PPDB' => route('admin.exams.index'), 'Hasil' => null]" />
    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">@foreach(['ditugaskan'=>'Ditugaskan','belum'=>'Belum mulai','berlangsung'=>'Sedang mengerjakan','selesai'=>'Selesai','waktu_habis'=>'Waktu habis','hasil_final'=>'Hasil final'] as $key=>$label)<div class="card"><p class="text-sm text-muted">{{ $label }}</p><p class="text-2xl font-bold">{{ $stats[$key] }}</p></div>@endforeach</div>
    <form method="GET" class="card mb-5 grid gap-3 md:grid-cols-3">
        <x-form-field name="q" label="Nama atau nomor pendaftaran" :value="$filters['q'] ?? ''" />
        @foreach(['year' => ['Tahun ajaran', $years], 'wave' => ['Gelombang', $waves], 'track' => ['Jalur', $tracks], 'package' => ['Paket', $packages]] as $key => [$label, $items])
            <div><label class="label" for="{{ $key }}">{{ $label }}</label><select class="input w-full" id="{{ $key }}" name="{{ $key }}"><option value="">Semua</option>@foreach($items as $item)<option value="{{ $item->id }}" @selected((string) ($filters[$key] ?? '') === (string) $item->id)>{{ $item->name }}@if($key === 'wave') · {{ $item->academicYear->name }}@endif</option>@endforeach</select></div>
        @endforeach
        <div><label class="label" for="status">Status</label><select class="input w-full" id="status" name="status"><option value="">Semua</option>@foreach(['not_started'=>'Belum Mulai','in_progress'=>'Sedang Mengerjakan','submitted'=>'Selesai','expired'=>'Waktu Habis'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
        <div class="flex items-end gap-2"><button class="btn-primary">Terapkan</button><a class="btn-ghost" href="{{ route('admin.exams.results.index') }}">Reset</a></div>
    </form>
    <div class="space-y-3">@forelse($assignments as $assignment)
        @php($attempt = $assignment->attempt)
        @php($final = $attempt && in_array($attempt->status->value, ['submitted', 'expired'], true))
        <article class="card space-y-2"><div class="flex flex-wrap justify-between gap-3"><div><h2 class="font-bold break-words">{{ $assignment->registration->full_name }}</h2><p class="text-sm text-muted">{{ $assignment->registration->registration_number }} · {{ $assignment->registration->academicYear->name }} · {{ $assignment->registration->wave->name }} · {{ $assignment->registration->track->name }}</p></div><span class="badge-info">{{ match($attempt?->status?->value) { 'in_progress'=>'Sedang Mengerjakan','submitted'=>'Selesai','expired'=>'Waktu Habis',default=>'Belum Mulai' } }}</span></div>
        <p class="break-words">{{ $assignment->version->package->name }} · Versi {{ $assignment->version->version_number }} · {{ $assignment->version->questions_count }} soal</p><p class="text-sm text-muted">Ditugaskan {{ $assignment->assigned_at->format('d/m/Y H:i') }} oleh {{ $assignment->assignedBy?->name ?? '—' }} · Terjawab {{ $attempt?->answers_count ?? 0 }} · Nilai {{ $final ? ($attempt->score ?? '—') : 'Belum tersedia' }}@if($final) · Selesai {{ $attempt->submitted_at?->format('d/m/Y H:i') ?? '—' }}@endif</p><a class="btn-outline" href="{{ route('admin.exams.results.show', $assignment) }}">Lihat Detail</a></article>
    @empty <div class="card text-muted">Belum ada penugasan yang sesuai.</div> @endforelse</div>
    <div class="mt-5">{{ $assignments->links() }}</div>
</x-layouts.dashboard>
