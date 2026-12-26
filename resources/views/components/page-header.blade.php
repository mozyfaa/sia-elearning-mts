@props(['title', 'subtitle' => null, 'breadcrumbs' => []])

<div class="page-heading mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="min-w-0">
        @if(!empty($breadcrumbs))
            <nav class="mb-1 flex items-center gap-1.5 text-sm text-muted" aria-label="Jejak navigasi">
                <a href="{{ route('dashboard') }}" class="hover:text-primary transition flex items-center gap-1">
                    <x-icon name="home" class="size-3.5" />
                    <span>Dasbor</span>
                </a>
                @foreach($breadcrumbs as $label => $url)
                    <x-icon name="chevron-right" class="size-3 text-slate-300" />
                    @if($loop->last || !$url)
                        <span class="text-ink font-semibold">{{ $label }}</span>
                    @else
                        <a href="{{ $url }}" class="hover:text-primary transition">{{ $label }}</a>
                    @endif
                @endforeach
            </nav>
        @endif
        <h1 class="text-2xl font-bold md:text-3xl text-ink tracking-tight">
            {{ $title }}
        </h1>
        @if($subtitle)
            <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $subtitle }}</p>
        @endif
    </div>

    @if(isset($actions) && $actions->isNotEmpty())
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endif
</div>
