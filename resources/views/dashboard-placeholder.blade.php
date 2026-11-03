<x-layouts.dashboard :title="$title">
    <x-page-header :title="$title" />
    <section class="card-highlight">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-primary text-white"><x-icon name="academic-cap" class="size-8" /></div>
            <div>
                <p class="text-sm font-medium text-primary">Assalamu’alaikum</p>
                <h2 class="mt-1 text-xl font-bold md:text-2xl">{{ auth()->user()->name }}</h2>
                <p class="mt-2 text-sm text-muted">Peran: {{ auth()->user()->role->label() }}</p>
            </div>
        </div>
    </section>
    <div class="mt-6 card">
        <p class="text-base leading-relaxed text-muted">Selamat datang di sistem informasi akademik. Pilih menu pada navigasi untuk membuka layanan madrasah.</p>
    </div>
</x-layouts.dashboard>
