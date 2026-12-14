<x-layouts.dashboard title="Tes Seleksi PPDB">
    <x-page-header title="Tes Seleksi PPDB" :breadcrumbs="['Tes Seleksi PPDB' => null]">
        <x-slot:actions><a class="btn-primary" href="{{ route('admin.exams.create') }}">Tambah Paket</a></x-slot:actions>
    </x-page-header>
    <nav class="mb-5 flex flex-wrap gap-3" aria-label="Menu tes seleksi"><a class="btn-outline" href="{{ route('admin.exams.assignments.index') }}">Daftar Penugasan</a><a class="btn-outline" href="{{ route('admin.exams.results.index') }}">Hasil Tes</a><a class="btn-outline" href="{{ route('admin.exams.requirements.index') }}">Kewajiban Tes</a></nav>
    @if($packages->isEmpty())
        <x-empty-state icon="folder" title="Belum ada paket tes" description="Buat paket untuk mulai menyusun soal seleksi." actionLabel="Tambah Paket" :actionUrl="route('admin.exams.create')" />
    @else
        <div class="grid gap-4 md:grid-cols-2">
        @foreach($packages as $package)
            @php($latest = $package->versions->first())
            <article class="card flex flex-col gap-3"><div><p class="text-sm font-semibold text-primary">{{ $package->versions_count }} versi</p><h2 class="text-xl font-bold break-words">{{ $package->name }}</h2><p class="mt-2 text-muted break-words">{{ $package->description }}</p></div>
                <p class="text-sm text-muted">{{ $latest ? 'Versi '.$latest->version_number.' · '.$latest->status->value.' · '.$latest->questions_count.' soal' : 'Belum ada versi' }}</p>
                <a class="btn-outline self-start" href="{{ route('admin.exams.show',$package) }}">Lihat Paket</a>
            </article>
        @endforeach
        </div><div class="mt-6">{{ $packages->links() }}</div>
    @endif
</x-layouts.dashboard>
