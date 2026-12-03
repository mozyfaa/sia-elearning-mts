@props(['name', 'title' => 'Konfirmasi Tindakan', 'message' => 'Apakah Anda yakin ingin melanjutkan tindakan ini?', 'confirmText' => 'Ya, Lanjutkan', 'cancelText' => 'Batal', 'variant' => 'danger'])
<div x-data="confirmDialog(@js($name))" @open-modal.window="show($event.detail)" @close-modal.window="if (($event.detail?.name || $event.detail) === @js($name)) close()" @keydown.escape.window="if (open) close()" x-cloak x-show="open" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="{{ $name }}-title">
    <div class="fixed inset-0 bg-ink/50" @click="close()" aria-hidden="true"></div>
    <div class="relative flex min-h-full items-center justify-center p-4 pointer-events-none">
        <div x-ref="panel" @keydown.tab="trap($event)" class="confirm-panel card pointer-events-auto w-full max-w-lg" x-transition>
            <h2 id="{{ $name }}-title" class="text-xl font-bold">{{ $title }}</h2>
            <div class="mt-3 text-sm leading-relaxed text-muted">{{ $slot->isEmpty() ? $message : $slot }}</div>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button x-ref="cancel" type="button" @click="close()" class="btn-ghost">{{ $cancelText }}</button>
                <button type="button" @click="confirm()" class="{{ match ($variant) { 'primary' => 'btn-primary', 'accent' => 'btn-accent', default => 'btn-danger' } }}">{{ $confirmText }}</button>
            </div>
        </div>
    </div>
</div>
