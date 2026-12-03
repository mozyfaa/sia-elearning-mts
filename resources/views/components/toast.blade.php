@props(['message' => null, 'type' => 'success'])
@php


    if (!$message && session()->has('success')) {
        $type = 'success';
        $message = session('success');
    } elseif (!$message && session()->has('error')) {
        $type = 'error';
        $message = session('error');
    } elseif (!$message && session()->has('warning')) {
        $type = 'warning';
        $message = session('warning');
    }
@endphp

@if ($message)
    <div
        x-data="{ show: true }"
        x-show="show"
        x-init="setTimeout(() => show = false, 4000)"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-2"
        x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed top-5 right-0 left-0 sm:left-auto sm:right-6 z-50 mx-4 sm:mx-0 max-w-md pointer-events-auto"
        role="alert"
    >
        <div class="flex items-start gap-3 p-4 bg-white rounded-xl shadow-lg border border-line
            @if($type === 'success') border-l-4 border-l-primary @endif
            @if($type === 'error') border-l-4 border-l-danger @endif
            @if($type === 'warning') border-l-4 border-l-accent @endif
        ">
            <div class="shrink-0 mt-0.5">
                @if($type === 'success')
                    <x-icon name="check-circle" class="size-5 text-primary" />
                @elseif($type === 'error')
                    <x-icon name="x-circle" class="size-5 text-danger" />
                @else
                    <x-icon name="exclamation-triangle" class="size-5 text-accent" />
                @endif
            </div>

            <div class="flex-1 text-sm text-ink leading-relaxed font-medium">
                {{ $message }}
            </div>

            <button
                type="button"
                @click="show = false"
                class="shrink-0 min-h-11 min-w-11 flex items-center justify-center text-muted hover:text-ink transition rounded-lg"
                aria-label="Tutup notifikasi"
            >
                <x-icon name="x-mark" class="size-4" />
            </button>
        </div>
    </div>
@endif
