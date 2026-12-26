@props([
    'id',
    'title',
    'subtitle' => null,
    'badge' => null,
    'height' => 'h-64 sm:h-72',
    'hasData' => true,
    'emptyMessage' => 'Belum ada data untuk periode ini',
])

<div class="chart-card card flex min-w-0 flex-col">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
        <div class="min-w-0 flex-1">
            <h3 class="text-base font-bold text-ink md:text-lg">
                {{ $title }}
            </h3>
            @if($subtitle)
                <p class="mt-0.5 text-sm leading-relaxed text-muted">{{ $subtitle }}</p>
            @endif
        </div>
        @if($badge || isset($actions))
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @if($badge)
                    <span class="badge-info">{{ $badge }}</span>
                @endif
                @if(isset($actions))
                    {{ $actions }}
                @endif
            </div>
        @endif
    </div>

    @if($hasData)
        <div class="relative min-w-0 w-full rounded-xl border border-line/60 bg-surface/50 p-2.5 sm:p-3 {{ $height }}">
            <canvas id="{{ $id }}" role="img" aria-label="{{ $title }}" aria-describedby="{{ $id }}-notice">{{ $subtitle ?? $title }}</canvas>
        </div>
        <p id="{{ $id }}-notice" class="help mt-2.5 flex items-center gap-1.5 text-xs">
            <x-icon name="information-circle" class="size-4 shrink-0 text-primary" />
            <span>Angka lengkap tersedia pada tabel di bawah grafik.</span>
        </p>
    @else
        <div class="flex flex-1 items-center justify-center py-2">
            <x-empty-state icon="chart-bar" :title="$emptyMessage" description="Grafik akan tampil otomatis setelah data untuk periode terpilih tersedia." />
        </div>
    @endif
    {{ $slot }}
</div>
