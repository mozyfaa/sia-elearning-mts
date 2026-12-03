@props([
    'icon' => 'folder',
    'title' => 'Belum Ada Data',
    'description' => 'Data yang Anda cari saat ini belum tersedia dalam sistem.',
    'actionLabel' => null,
    'actionUrl' => null,
])

<div class="empty-state flex flex-col items-center justify-center p-8 sm:p-12 text-center rounded-2xl border border-dashed border-line bg-surface">
    <div class="flex size-14 items-center justify-center rounded-2xl bg-secondary text-primary-dark mb-4">
        <x-icon :name="$icon" class="size-7" />
    </div>

    <h4 class="text-base font-bold text-ink sm:text-lg">
        {{ $title }}
    </h4>

    <p class="mt-1 max-w-sm text-sm text-muted">
        {{ $description }}
    </p>

    @if($actionLabel && $actionUrl)
        <div class="mt-5">
            <a href="{{ $actionUrl }}" class="btn-primary">
                {{ $actionLabel }}
            </a>
        </div>
    @endif
</div>
