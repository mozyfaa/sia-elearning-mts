<x-layouts.public :title="$pageTitle" :metaDescription="$metaDescription">
    <article class="mx-auto w-full max-w-3xl px-4 py-12 sm:px-6 lg:px-8 md:py-20">
        <nav aria-label="Jejak navigasi" class="mb-8 flex flex-wrap gap-2 text-sm text-muted"><a href="{{ route('home') }}" class="hover:text-primary">Beranda</a><span aria-hidden="true">/</span><a href="{{ route('news.index') }}" class="hover:text-primary">Berita & Pengumuman</a></nav>
        <header><div class="mb-4 flex flex-wrap items-center gap-2"><span class="badge-info">{{ $announcement->category->label() }}</span>@if($announcement->is_important)<x-status-badge status="important" type="important" />@endif</div>
            <h1 class="text-2xl font-bold leading-tight md:text-3xl">{{ $announcement->title }}</h1>
            <p class="mt-5 text-sm text-muted">Oleh {{ $announcement->author->name }}</p><x-hijri-date :date="$announcement->published_at" class="mt-2 block text-sm text-muted" />
        </header>
        @if($announcement->image)<img data-reveal src="{{ asset('storage/'.$announcement->image) }}" alt="{{ $announcement->title }}" loading="lazy" class="mt-8 aspect-video w-full rounded-2xl object-cover">@endif
        @php
            // Older seeded articles may contain markup; render all article bodies as escaped text.
            $plainContent = preg_replace('~<(?:br\s*/?|/p|/div)>~i', "\n", $announcement->content);
            $plainContent = html_entity_decode(strip_tags($plainContent), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        @endphp
        <div data-reveal class="mt-8 min-w-0 whitespace-pre-line text-base leading-7">{{ trim($plainContent) }}</div>
        <a href="{{ route('news.index') }}" class="btn-outline mt-10"><x-icon name="arrow-left" />Kembali ke Berita</a>
        <section class="mt-12 border-t border-line pt-8"><h2 data-reveal class="mb-6 text-xl font-bold md:text-2xl">Informasi Terkait</h2><div class="grid gap-4 md:grid-cols-2">@forelse($related as $news)<div data-reveal data-reveal-delay="{{ ($loop->index % 2) * 60 }}" class="grid min-w-0">@include('public.partials.news-card')</div>@empty<div data-reveal class="col-span-full"><x-empty-state icon="newspaper" title="Belum ada informasi terkait" description="Publikasi lain dengan kategori yang sama akan ditampilkan di sini." /></div>@endforelse</div></section>
    </article>
</x-layouts.public>
