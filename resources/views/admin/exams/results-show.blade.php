<x-layouts.dashboard title="Detail Hasil Tes">
    <x-page-header title="Detail Hasil Tes" :breadcrumbs="['Hasil Tes' => route('admin.exams.results.index'), 'Detail' => null]" />
    <section class="card max-w-3xl space-y-4"><div><h2 class="text-xl font-bold break-words">{{ $assignment->registration->full_name }}</h2><p class="text-muted">{{ $assignment->registration->registration_number }} · {{ $assignment->registration->academicYear->name }} · {{ $assignment->registration->wave->name }} · {{ $assignment->registration->track->name }}</p></div>
    <p>{{ $assignment->version->package->name }} · Versi {{ $assignment->version->version_number }} · {{ $assignment->version->duration_minutes }} menit</p>
    <p>Status: {{ match($assignment->attempt?->status?->value) { 'in_progress'=>'Sedang Mengerjakan','submitted'=>'Selesai','expired'=>'Waktu Habis',default=>'Belum Mulai' } }}</p>
    @if($final)<dl class="grid gap-3 sm:grid-cols-2">@foreach(['Jumlah soal'=>$total,'Terjawab'=>$answered,'Benar'=>$correct,'Salah'=>$answered-$correct,'Tidak dijawab'=>$total-$answered,'Nilai akhir'=>$assignment->attempt->score ?? 'Belum tersedia','Mulai'=>$assignment->attempt->started_at?->format('d/m/Y H:i'),'Selesai'=>$assignment->attempt->submitted_at?->format('d/m/Y H:i')] as $label=>$value)<div><dt class="text-muted text-sm">{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>@endforeach</dl>@else<p class="text-muted">Hasil belum tersedia sampai tes selesai.</p>@endif
    </section>
</x-layouts.dashboard>
