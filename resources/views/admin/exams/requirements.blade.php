<x-layouts.dashboard title="Kewajiban Tes Seleksi">
    @include('admin.content.errors')
    <x-page-header title="Pengaturan Kewajiban Tes" :breadcrumbs="['Tes Seleksi PPDB' => route('admin.exams.index'), 'Kewajiban' => null]" />
    <p class="mb-5 text-muted">Aturan baru disimpan nonaktif. Aturan aktif hanya berlaku bagi pendaftaran yang dibuat sejak tanggal efektif; keputusan penerimaan tetap dilakukan pengelola.</p>
    @if(auth()->user()->isSuperAdmin())
    <form method="POST" action="{{ route('admin.exams.requirements.store') }}" class="card mb-5 grid gap-4 md:grid-cols-2">@csrf
        <div><label class="label" for="academic_year_id">Tahun ajaran</label><select class="input w-full" id="academic_year_id" name="academic_year_id" required><option value="">Pilih tahun</option>@foreach($years as $year)<option value="{{ $year->id }}">{{ $year->name }}</option>@endforeach</select></div>
        <div><label class="label" for="exam_version_id">Versi tes terbit</label><select class="input w-full" id="exam_version_id" name="exam_version_id" required><option value="">Pilih versi</option>@foreach($versions as $version)<option value="{{ $version->id }}">{{ $version->package->name }} · Versi {{ $version->version_number }}</option>@endforeach</select></div>
        <div><label class="label" for="ppdb_wave_id">Gelombang</label><select class="input w-full" id="ppdb_wave_id" name="ppdb_wave_id"><option value="">Semua gelombang</option>@foreach($waves as $wave)<option value="{{ $wave->id }}">{{ $wave->name }} · Tahun #{{ $wave->academic_year_id }}</option>@endforeach</select></div>
        <div><label class="label" for="ppdb_track_id">Jalur</label><select class="input w-full" id="ppdb_track_id" name="ppdb_track_id"><option value="">Semua jalur</option>@foreach($tracks as $track)<option value="{{ $track->id }}">{{ $track->name }}</option>@endforeach</select></div>
        <x-form-field name="effective_from" label="Tanggal efektif" type="date" :min="today()->addDay()->toDateString()" required />
        <div class="flex items-end"><button class="btn-primary">Simpan Aturan Nonaktif</button></div>
    </form>
    @endif
    <div class="space-y-3">@forelse($requirements as $requirement)
        <article class="card space-y-2"><div class="flex flex-wrap justify-between gap-3"><h2 class="font-bold break-words">{{ $requirement->version->package->name }} · Versi {{ $requirement->version->version_number }}</h2><span class="badge-info">{{ $requirement->is_enabled ? 'Aktif' : 'Nonaktif' }}</span></div><p>{{ $requirement->academicYear->name }} · {{ $requirement->wave?->name ?? 'Semua gelombang' }} · {{ $requirement->track?->name ?? 'Semua jalur' }}</p><p class="text-muted text-sm">Efektif {{ $requirement->effective_from->format('d/m/Y') }}</p>
        @if(auth()->user()->isSuperAdmin() && $requirement->effective_from->isFuture())<form id="requirement-{{ $requirement->id }}" method="POST" action="{{ route('admin.exams.requirements.update', $requirement) }}">@csrf @method('PUT')<input type="hidden" name="is_enabled" value="{{ $requirement->is_enabled ? '0' : '1' }}"><button type="button" class="btn-outline" x-data @click="$dispatch('open-modal', { name:'requirement-confirm', form:'requirement-{{ $requirement->id }}' })">{{ $requirement->is_enabled ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif</article>
    @empty <div class="card text-muted">Belum ada aturan kewajiban tes.</div> @endforelse</div>
    <div class="mt-5">{{ $requirements->links() }}</div>
    <x-confirm-modal name="requirement-confirm" variant="primary" title="Ubah status aturan?" message="Perubahan berlaku untuk cakupan dan tanggal efektif yang tercantum." />
</x-layouts.dashboard>
