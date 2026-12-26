@props([
    'title' => null,
    'label' => null,
    'value' => '',
    'icon' => null,
    'description' => null,
    'badge' => null,
    'color' => 'primary',
    'highlight' => true,
])

@php
    $displayTitle = $title ?? $label ?? '';

    $tone = in_array($color, ['primary', 'accent', 'warning', 'danger', 'info', 'neutral'], true)
        ? $color
        : 'primary';

    $iconClasses = match ($tone) {
        'danger' => 'bg-danger-soft text-danger border-danger/20',
        'warning', 'accent' => 'bg-warning-soft text-accent-dark border-accent/25',
        'info' => 'bg-surface text-ink border-line',
        'neutral' => 'bg-surface text-muted border-line',
        default => 'bg-secondary text-primary-dark border-primary/15',
    };

    $valueClass = match ($tone) {
        'danger' => 'text-danger',
        'warning', 'accent' => 'text-accent-dark',
        'info', 'neutral' => 'text-ink',
        default => 'text-primary-dark',
    };

    $badgeClass = match ($tone) {
        'danger' => 'badge-danger',
        'warning', 'accent' => 'badge-warning',
        'info', 'neutral' => 'badge-info',
        default => 'badge-success',
    };
@endphp

<div data-tone="{{ $tone }}" {{ $attributes->merge(['class' => 'stat-card ' . ($highlight ? 'card-highlight' : 'card') . ' flex flex-col justify-between transition-shadow hover:shadow-md']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold tracking-wide text-muted">{{ $displayTitle }}</p>
            <h3 class="mt-2 font-extrabold tracking-tight tabular-nums {{ $valueClass }}">
                {{ $value }}
            </h3>
        </div>

        @if($icon)
            <div class="flex size-9 shrink-0 items-center justify-center rounded-xl border sm:size-10 {{ $iconClasses }}">
                <x-icon :name="$icon" class="size-5" />
            </div>
        @endif
    </div>

    @if(trim((string) $slot) !== '')
        <div class="mt-3">{{ $slot }}</div>
    @endif

    @if($description || $badge)
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-line/70 pt-3 text-xs text-muted">
            <span class="min-w-0">{{ $description }}</span>
            @if($badge)
                <span class="{{ $badgeClass }} shrink-0">{{ $badge }}</span>
            @endif
        </div>
    @endif
</div>
