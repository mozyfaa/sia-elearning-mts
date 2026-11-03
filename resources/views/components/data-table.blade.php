@props(['paginator' => null, 'empty' => false, 'emptyTitle' => 'Belum ada data', 'emptyDescription' => 'Data akan muncul di sini setelah ditambahkan.'])
<div {{ $attributes->class(['min-w-0 space-y-4']) }}>
    @if($empty || ($paginator && $paginator->isEmpty()))
        <x-empty-state :title="$emptyTitle" :description="$emptyDescription" />
    @else
        <div class="table-wrap" role="region" aria-label="Tabel data" tabindex="0"><table class="table">{{ $slot }}</table></div>
    @endif
    @if($paginator && $paginator->hasPages())<div>{{ $paginator->links() }}</div>@endif
</div>
