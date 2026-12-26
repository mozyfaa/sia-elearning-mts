<x-layouts.public :title="$pageTitle" :metaDescription="$metaDescription">
    @include('public.partials.banner')
    <div class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-6 lg:px-8 md:py-20">
        <nav aria-label="Filter kategori" class="mb-8 flex flex-wrap gap-2">
            <a href="{{ route('news.index') }}" class="{{ $category === null ? 'btn-primary' : 'btn-outline' }}" @if($category === null) aria-current="page" @endif>Semua</a>
            @foreach(\App\Enums\AnnouncementCategory::cases() as $option)<a href="{{ route('news.index', ['category'=>$option->value]) }}" class="{{ $category === $option ? 'btn-primary' : 'btn-outline' }}" @if($category === $option) aria-current="page" @endif>{{ $option->label() }}</a>@endforeach
        </nav>
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">@forelse($announcements as $news)<div data-reveal data-reveal-delay="{{ ($loop->index % 3) * 60 }}" class="grid min-w-0">@include('public.partials.news-card')</div>@empty<div data-reveal class="col-span-full"><x-empty-state icon="newspaper" title="Belum ada berita" description="Belum ada publikasi untuk kategori yang dipilih." /></div>@endforelse</div>
        @if($announcements->hasPages())<div data-reveal class="mt-8">{{ $announcements->links() }}</div>@endif
    </div>
</x-layouts.public>
