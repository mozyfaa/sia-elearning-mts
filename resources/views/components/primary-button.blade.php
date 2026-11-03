<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn-primary']) }}>
    @if($attributes->has('x-bind:disabled'))
        <span x-show="!submitting">{{ $slot }}</span><span x-cloak x-show="submitting" role="status">Menyimpan…</span>
    @else
        {{ $slot }}
    @endif
</button>
