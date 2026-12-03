@props([
    'id',
    'title',
    'subtitle' => null,
    'height' => 'h-72',
    'hasData' => true,
    'emptyMessage' => 'Belum ada data untuk periode ini',
])

<div class="chart-card card min-w-0 flex flex-col">
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h3 class="text-base font-semibold text-ink md:text-lg">
                {{ $title }}
            </h3>
            @if($subtitle)
                <p class="text-sm text-muted mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>
        @if(isset($actions))
            <div>{{ $actions }}</div>
        @endif
    </div>

    @if($hasData)
    <div class="relative min-w-0 w-full {{ $height }}">
        <canvas id="{{ $id }}" role="img" aria-label="{{ $title }}" aria-describedby="{{ $id }}-notice">{{ $subtitle ?? $title }}</canvas>
    </div>
    <p id="{{ $id }}-notice" class="help mt-2">Angka lengkap tersedia pada tabel di bawah grafik.</p>
    @else
        <x-empty-state :title="$emptyMessage" />
    @endif
    {{ $slot }}
</div>
