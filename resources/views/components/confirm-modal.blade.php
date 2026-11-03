@props([
    'name',
    'title' => 'Konfirmasi Aksi',
    'message' => 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    'confirmText' => 'Ya, Lanjutkan',
    'cancelText' => 'Batal',
    'variant' => 'danger', // 'danger' | 'primary' | 'accent'
])

<div
    x-data="{ open: false, targetForm: null, customData: null }"
    x-on:open-modal.window="if ($event.detail.name === '{{ $name }}') { open = true; targetForm = $event.detail.form || null; customData = $event.detail.data || null; }"
    x-on:close-modal.window="if ($event.detail.name === '{{ $name }}') { open = false; targetForm = null; }"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    class="relative z-50"
    style="display: none;"
>
    <!-- Backdrop -->
    <div
        x-show="open"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-ink/50 backdrop-blur-xs transition-opacity"
        @click="open = false"
    ></div>

    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div
                x-show="open"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg p-6 border border-line"
                @click.stop
            >
                <div class="flex items-start gap-4">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl
                        @if($variant === 'danger') bg-danger-soft text-danger
                        @elseif($variant === 'accent') bg-warning-soft text-accent-dark
                        @else bg-secondary text-primary @endif"
                    >
                        <x-icon name="{{ $variant === 'danger' ? 'trash' : 'exclamation-triangle' }}" class="size-6" />
                    </div>

                    <div class="flex-1">
                        <h3 class="text-lg font-bold text-ink" id="modal-title">
                            {{ $title }}
                        </h3>
                        <div class="mt-2 text-sm text-muted leading-relaxed">
                            {{ $slot->isEmpty() ? $message : $slot }}
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        @click="open = false"
                        class="btn-ghost"
                    >
                        {{ $cancelText }}
                    </button>

                    <button
                        type="button"
                        @click="
                            if (targetForm) {
                                document.getElementById(targetForm)?.submit();
                            } else {
                                $dispatch('confirmed', { name: '{{ $name }}', data: customData });
                            }
                            open = false;
                        "
                        class="{{ $variant === 'danger' ? 'btn-danger' : ($variant === 'accent' ? 'btn-accent' : 'btn-primary') }}"
                    >
                        {{ $confirmText }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
