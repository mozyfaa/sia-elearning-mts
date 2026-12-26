<x-layouts.public :title="$pageTitle" :metaDescription="$metaDescription">
    @if($activeWave)
        @push('styles')
            <style>@media (width < 64rem) { body { padding-bottom: calc(var(--spacing) * 24); } }</style>
        @endpush
    @endif
    @include('public.partials.banner')
    <div class="mx-auto w-full max-w-6xl space-y-12 px-4 py-12 sm:px-6 lg:px-8 md:py-20 {{ $activeWave ? 'pb-32 lg:pb-20' : '' }}">
        <section data-reveal class="card-highlight"><p class="mb-2 text-sm font-semibold text-primary">{{ $academicYear ? 'Tahun Ajaran '.$academicYear->name : 'Tahun ajaran belum ditetapkan' }}</p>
            <h2 class="text-xl font-bold md:text-2xl">{{ $activeWave ? $activeWave->name.' Dibuka' : 'Pendaftaran Belum Dibuka / Ditutup' }}</h2>
            @if($activeWave)<p class="mt-3 text-sm text-muted">Pendaftaran tersedia sampai {{ $activeWave->end_date->locale('id')->translatedFormat('j F Y') }}.</p><a href="{{ route('ppdb.register') }}" class="btn-accent mt-6">Daftar PPDB <x-icon name="arrow-right" /></a>@else<p class="mt-3 text-sm text-muted">Pantau jadwal di bawah ini atau hubungi madrasah untuk informasi berikutnya.</p><button class="btn-primary mt-6" disabled>Pendaftaran Belum Dibuka</button>@endif
        </section>
        <section><h2 data-reveal class="mb-6 text-xl font-bold md:text-2xl">Jadwal Gelombang</h2><div class="grid gap-4 md:grid-cols-3">@forelse($waves as $wave)
            @php
                $waveStatus = $wave->isOpen() ? 'active' : (today()->lt($wave->start_date) ? 'upcoming' : 'closed');
            @endphp
            <article data-reveal data-reveal-delay="{{ ($loop->index % 3) * 60 }}" class="card"><div class="mb-4 flex flex-wrap items-center justify-between gap-2"><h3 class="text-lg font-semibold">{{ $wave->name }}</h3><x-status-badge :status="$waveStatus" type="wave" /></div><dl class="space-y-3 text-sm"><div><dt class="text-muted">Mulai</dt><dd class="font-semibold">{{ $wave->start_date->locale('id')->translatedFormat('j F Y') }}</dd></div><div><dt class="text-muted">Selesai</dt><dd class="font-semibold">{{ $wave->end_date->locale('id')->translatedFormat('j F Y') }}</dd></div></dl></article>
            @empty<div data-reveal class="col-span-full"><x-empty-state icon="calendar" title="Jadwal belum tersedia" description="Jadwal akan diumumkan setelah tahun ajaran dan gelombang ditetapkan." /></div>@endforelse</div>
        </section>
        <section><h2 data-reveal class="mb-6 text-xl font-bold md:text-2xl">Jalur Pendaftaran</h2><div class="grid gap-4 md:grid-cols-3">@forelse($tracks as $track)<article data-reveal data-reveal-delay="{{ ($loop->index % 3) * 60 }}" class="card"><span class="badge-info">{{ $track->code }}</span><h3 class="mt-3 text-lg font-semibold">{{ $track->name }}</h3><p class="mt-3 text-sm text-muted">{{ $track->requires_kip ? 'Kartu Indonesia Pintar (KIP) wajib dilampirkan pada jalur ini.' : 'Lengkapi persyaratan umum dan dokumen pendaftaran.' }}</p></article>@empty<div data-reveal class="col-span-full"><x-empty-state icon="folder" title="Jalur belum tersedia" description="Pilihan jalur akan diumumkan oleh panitia PPDB." /></div>@endforelse</div></section>
        <section data-reveal><h2 class="mb-3 text-xl font-bold md:text-2xl">Kuota & Sisa Kursi</h2><p class="mb-6 text-sm text-muted">Sisa kursi dihitung dari kuota dikurangi jumlah pendaftar yang telah diterima pada gelombang dan jalur yang sama.</p>
            @if($waves->isNotEmpty() && $tracks->isNotEmpty())
            <x-data-table><thead><tr><th>Gelombang</th><th>Jalur</th><th>Kuota</th><th>Diterima</th><th>Sisa Kursi</th></tr></thead><tbody>
                @foreach($waves as $wave) @foreach($tracks as $track)
                    @php
                        $quota = $wave->quotas->firstWhere('ppdb_track_id', $track->id);
                        $accepted = (int) ($acceptedCounts->get($wave->id.':'.$track->id)?->total ?? 0);
                        $remaining = $quota ? max(0, $quota->quota - $accepted) : null;
                    @endphp
                    <tr><td>{{ $wave->name }}</td><td>{{ $track->name }}</td><td class="tabular-nums">{{ $quota?->quota ?? 'Belum diatur' }}</td><td class="tabular-nums">{{ $accepted }}</td><td class="font-semibold tabular-nums text-primary">{{ $remaining ?? 'Belum diatur' }}</td></tr>
                @endforeach @endforeach
            </tbody></x-data-table>
            @else<x-empty-state title="Kuota belum tersedia" description="Kuota akan tampil setelah gelombang dan jalur ditetapkan." />@endif
        </section>
        <section class="grid gap-6 md:grid-cols-2">@foreach(['Persyaratan Pendaftaran'=>$school->ppdb_requirements,'Alur Pendaftaran'=>$school->ppdb_flow] as $label=>$text)<div data-reveal data-reveal-delay="{{ $loop->index * 80 }}" class="card"><h2 class="mb-4 text-xl font-bold">{{ $label }}</h2><p class="whitespace-pre-line text-base leading-7">{{ $text ?: 'Informasi akan segera diumumkan oleh panitia PPDB.' }}</p></div>@endforeach</section>
    </div>
    @if($activeWave)<div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white p-3 lg:hidden"><a href="{{ route('ppdb.register') }}" class="btn-accent w-full">Daftar PPDB</a></div>@endif
</x-layouts.public>
