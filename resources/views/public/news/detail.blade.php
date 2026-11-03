<x-layouts.public :title="$announcement->title" :metaDescription="$announcement->excerpt">
    <article class="mx-auto w-full max-w-4xl px-4 sm:px-6 lg:px-8 py-10 md:py-16">
        <!-- Breadcrumb -->
        <nav class="mb-6 flex items-center gap-2 text-xs text-muted">
            <a href="{{ route('home') }}" class="hover:text-primary transition">Beranda</a>
            <x-icon name="chevron-right" class="size-3" />
            <a href="{{ route('news.index') }}" class="hover:text-primary transition">Berita & Pengumuman</a>
            <x-icon name="chevron-right" class="size-3" />
            <span class="text-ink font-semibold truncate">{{ Str::limit($announcement->title, 40) }}</span>
        </nav>

        <!-- Header -->
        <header class="mb-8">
            <div class="flex items-center gap-2 mb-3">
                <span class="badge badge-info">{{ $announcement->category->label() }}</span>
                @if($announcement->is_important)
                    <span class="badge badge-gold">Penting</span>
                @endif
                <span class="text-xs text-muted">&bull;</span>
                <time datetime="{{ $announcement->published_at }}" class="text-xs text-muted">
                    {{ $announcement->published_at?->format('l, d F Y') }}
                </time>
            </div>

            <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-ink leading-tight">
                {{ $announcement->title }}
            </h1>

            <div class="mt-4 flex items-center gap-3 text-xs text-muted border-b border-line pb-4">
                <div class="flex size-7 items-center justify-center rounded-full bg-secondary text-primary font-bold">
                    {{ substr($announcement->author->name, 0, 1) }}
                </div>
                <span>Ditulis oleh: <strong class="text-ink">{{ $announcement->author->name }}</strong></span>
            </div>
        </header>

        <!-- Main Featured Image -->
        @if($announcement->image && file_exists(public_path('storage/' . $announcement->image)))
            <div class="mb-8 rounded-2xl overflow-hidden border border-line shadow-card">
                <img src="{{ asset('storage/' . $announcement->image) }}" alt="{{ $announcement->title }}" class="w-full h-auto max-h-[480px] object-cover">
            </div>
        @endif

        <!-- Article Content -->
        <div class="prose max-w-none text-ink/90 text-base leading-7 space-y-4 font-normal">
            {!! $announcement->content !!}
        </div>

        <!-- Back to news -->
        <div class="mt-12 pt-6 border-t border-line flex items-center justify-between">
            <a href="{{ route('news.index') }}" class="btn-outline">
                <x-icon name="arrow-left" class="size-4" />
                <span>Kembali ke Daftar Berita</span>
            </a>
        </div>

        <!-- Related News -->
        @if($related->isNotEmpty())
            <div class="mt-16 pt-10 border-t border-line">
                <h3 class="text-xl font-bold text-ink mb-6">Informasi Terkait Lainnya</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($related as $rel)
                        <div class="card p-4 hover:shadow-md transition flex flex-col justify-between">
                            <div>
                                <span class="badge badge-info text-[10px] mb-2">{{ $rel->category->label() }}</span>
                                <h4 class="font-bold text-sm text-ink line-clamp-2 hover:text-primary transition">
                                    <a href="{{ route('news.detail', $rel->slug) }}">
                                        {{ $rel->title }}
                                    </a>
                                </h4>
                                <p class="text-xs text-muted mt-1.5 line-clamp-2">{{ $rel->excerpt }}</p>
                            </div>
                            <div class="mt-3 text-[11px] text-muted">
                                {{ $rel->published_at?->format('d M Y') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </article>
</x-layouts.public>
