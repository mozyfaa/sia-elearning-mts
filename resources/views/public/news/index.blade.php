<x-layouts.public title="Berita & Pengumuman">
    <section class="bg-primary text-white py-12 md:py-16">
        <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 text-center">
            <span class="inline-block rounded-full bg-white/10 px-3.5 py-1 text-xs font-semibold text-white/90 mb-3">
                Informasi Terkini
            </span>
            <h1 class="text-3xl font-extrabold sm:text-4xl text-white">
                Berita & Pengumuman Madrasah
            </h1>
            <p class="mt-3 max-w-2xl mx-auto text-sm sm:text-base text-white/80">
                Pusat publikasi agenda kegiatan, prestasi santri, dan pengumuman resmi madrasah.
            </p>
        </div>
    </section>

    <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 py-10 md:py-14">
        <!-- Category Filter Pills -->
        <div class="flex items-center gap-2 mb-8 overflow-x-auto pb-2">
            <a
                href="{{ route('news.index') }}"
                class="px-4 py-2 rounded-full text-xs font-semibold transition shrink-0 {{ !$category ? 'bg-primary text-white' : 'bg-white border border-line text-muted hover:border-primary' }}"
            >
                Semua Informasi
            </a>
            <a
                href="{{ route('news.index', ['category' => 'berita']) }}"
                class="px-4 py-2 rounded-full text-xs font-semibold transition shrink-0 {{ $category === 'berita' ? 'bg-primary text-white' : 'bg-white border border-line text-muted hover:border-primary' }}"
            >
                Berita Kegiatan
            </a>
            <a
                href="{{ route('news.index', ['category' => 'pengumuman']) }}"
                class="px-4 py-2 rounded-full text-xs font-semibold transition shrink-0 {{ $category === 'pengumuman' ? 'bg-primary text-white' : 'bg-white border border-line text-muted hover:border-primary' }}"
            >
                Pengumuman Resmi
            </a>
        </div>

        @if($announcements->isEmpty())
            <x-empty-state
                icon="newspaper"
                title="Tidak Ada Berita Ditemukan"
                description="Belum ada artikel atau pengumuman yang sesuai dengan kategori yang dipilih."
            />
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($announcements as $news)
                    <article class="card flex flex-col justify-between overflow-hidden p-0 hover:shadow-lg transition">
                        <!-- Image Cover -->
                        <a href="{{ route('news.detail', $news->slug) }}" class="block aspect-video w-full bg-slate-100 overflow-hidden relative">
                            @if($news->image && file_exists(public_path('storage/' . $news->image)))
                                <img src="{{ asset('storage/' . $news->image) }}" alt="{{ $news->title }}" class="w-full h-full object-cover hover:scale-105 transition duration-300" loading="lazy">
                            @else
                                <div class="w-full h-full flex items-center justify-center bg-secondary text-primary">
                                    <x-icon name="photo" class="size-10 text-primary/40" />
                                </div>
                            @endif

                            @if($news->is_important)
                                <div class="absolute top-3 left-3">
                                    <span class="badge badge-gold">Penting</span>
                                </div>
                            @endif
                        </a>

                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center gap-2 mb-2 text-xs text-muted">
                                    <span class="badge badge-info">{{ $news->category->label() }}</span>
                                    <span>&bull;</span>
                                    <time datetime="{{ $news->published_at }}">{{ $news->published_at?->format('d M Y') }}</time>
                                </div>
                                <h3 class="font-bold text-base text-ink line-clamp-2 hover:text-primary transition">
                                    <a href="{{ route('news.detail', $news->slug) }}">
                                        {{ $news->title }}
                                    </a>
                                </h3>
                                <p class="mt-2 text-xs text-muted leading-relaxed line-clamp-3">
                                    {{ $news->excerpt }}
                                </p>
                            </div>

                            <div class="mt-4 pt-3 border-t border-line">
                                <a href="{{ route('news.detail', $news->slug) }}" class="inline-flex items-center gap-1 text-xs font-bold text-primary hover:text-primary-dark transition">
                                    <span>Baca Selengkapnya</span>
                                    <x-icon name="arrow-right" class="size-3.5" />
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $announcements->links() }}
            </div>
        @endif
    </div>
</x-layouts.public>
