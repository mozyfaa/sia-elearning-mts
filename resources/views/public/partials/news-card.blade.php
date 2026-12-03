<article class="news-card card flex min-w-0 flex-col overflow-hidden">
    <a href="{{ route('news.detail', $news->slug) }}" class="mb-4 block aspect-video overflow-hidden rounded-xl bg-secondary" aria-label="Baca {{ $news->title }}">
        @if($news->image)
            <img src="{{ asset('storage/'.$news->image) }}" alt="{{ $news->title }}" loading="lazy" class="h-full w-full object-cover">
        @else
            <span class="flex h-full items-center justify-center text-primary"><x-icon name="newspaper" class="size-12" /></span>
        @endif
    </a>
    <div class="mb-3 flex flex-wrap items-center gap-2"><span class="badge-info">{{ $news->category->label() }}</span>@if($news->is_important)<x-status-badge status="important" type="important" />@endif</div>
    <h3 class="text-base font-semibold md:text-lg"><a href="{{ route('news.detail', $news->slug) }}" class="hover:text-primary">{{ $news->title }}</a></h3>
    <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-muted">{{ $news->excerpt }}</p>
    <x-hijri-date :date="$news->published_at" format="gregorian" class="mt-4 text-xs text-muted" />
</article>
