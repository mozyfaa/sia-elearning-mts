@props([
    'id',
    'title',
    'subtitle' => null,
    'height' => 'h-72',
])

<div class="card flex flex-col justify-between">
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h3 class="text-base font-semibold text-ink md:text-lg">
                {{ $title }}
            </h3>
            @if($subtitle)
                <p class="text-xs text-muted mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>
        @if(isset($actions))
            <div>{{ $actions }}</div>
        @endif
    </div>

    <div class="relative w-full {{ $height }}">
        <canvas id="{{ $id }}" role="img" aria-label="{{ $title }}">{{ $subtitle ?? $title }}</canvas>
    </div>
</div>
