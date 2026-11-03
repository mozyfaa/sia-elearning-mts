<x-layouts.dashboard title="Profil Akun">
    @isset($header)<div class="mb-6">{{ $header }}</div>@endisset
    {{ $slot }}
</x-layouts.dashboard>
