<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold text-ink tracking-tight md:text-3xl">
            {{ __('Profil') }}
        </h1>
    </x-slot>

    <div class="pb-8">
        <div class="mx-auto max-w-4xl space-y-6">
            <div class="card">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="card">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="card">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
