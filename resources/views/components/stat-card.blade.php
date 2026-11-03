@props([
    'title' => null,
    'label' => null,
    'value' => '',
    'icon' => null,
    'description' => null,
    'badge' => null,
    'color' => 'primary',
    'highlight' => false,
])

@php
    $displayTitle = $title ?? $label ?? '';

    $colorClasses = match($color) {
        'info' => 'bg-blue-50 text-blue-600 border-blue-200/60',
        'danger' => 'bg-rose-50 text-rose-600 border-rose-200/60',
        'warning' => 'bg-amber-50 text-amber-600 border-amber-200/60',
        'success' => 'bg-emerald-50 text-emerald-600 border-emerald-200/60',
        'neutral' => 'bg-slate-50 text-slate-600 border-slate-200/60',
        default => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
    };
@endphp

<div class="{{ $highlight ? 'card-highlight' : 'card' }} flex flex-col justify-between">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-muted">{{ $displayTitle }}</p>
            <h3 class="mt-2 text-2xl font-extrabold sm:text-3xl text-primary tracking-tight tabular-nums">
                {{ $value }}
            </h3>
        </div>

        @if($icon)
            <div class="flex size-11 shrink-0 items-center justify-center rounded-xl shadow-xs border {{ $colorClasses }}">
                <x-icon :name="$icon" class="size-6" />
            </div>
        @endif
    </div>

    @if($description || $badge)
        <div class="mt-3 flex items-center justify-between border-t border-line/50 pt-2.5 text-xs text-muted">
            <span>{{ $description }}</span>
            @if($badge)
                <span class="badge badge-success">{{ $badge }}</span>
            @endif
        </div>
    @endif
</div>
