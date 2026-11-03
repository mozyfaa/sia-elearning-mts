<x-guest-layout>
    <div class="mb-4 text-sm text-muted">
        {{ __('Ini adalah area aman. Konfirmasikan kata sandi Anda sebelum melanjutkan.') }}
    </div>

    <form x-data="{ submitting: false }" @submit="submitting = true" method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Kata Sandi')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end mt-4">
            <x-primary-button x-bind:disabled="submitting">
                {{ __('Konfirmasi') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
