@props([
    'paginator' => null,
])

<div class="space-y-4">
    <div class="table-wrap">
        <table class="table">
            {{ $slot }}
        </table>
    </div>

    @if($paginator && $paginator->hasPages())
        <div class="mt-4 px-2">
            {{ $paginator->links() }}
        </div>
    @endif
</div>
