<x-guest-layout>
    <div class="mb-4 text-sm text-muted">
        {{ __('Sebelum melanjutkan, verifikasi alamat email Anda melalui tautan yang telah dikirim. Anda dapat meminta tautan baru jika belum menerimanya.') }}
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-primary">
            {{ __('Tautan verifikasi baru telah dikirim ke alamat email Anda.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form x-data="{ submitting: false }" @submit="submitting = true" method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button x-bind:disabled="submitting">
                    {{ __('Kirim Ulang Email Verifikasi') }}
                </x-primary-button>
            </div>
        </form>

        <form x-data="{ submitting: false }" @submit="submitting = true" data-page-loader-submit method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-muted hover:text-ink rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                {{ __('Keluar') }}
            </button>
        </form>
    </div>
</x-guest-layout>
