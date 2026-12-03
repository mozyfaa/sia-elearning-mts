<x-layouts.public title="Masuk ke Akun">
    <section class="mx-auto w-full auth-section px-4 py-12 md:py-20">
        <div class="auth-intro mb-6 text-center">
            <p class="text-sm font-semibold uppercase tracking-widest text-primary">Layanan Akademik</p>
            <h1 class="mt-3 text-3xl font-extrabold md:text-4xl">Akun Madrasah</h1>
            <p class="mt-5 text-base leading-7 text-muted">Satu tempat untuk informasi akademik, pendaftaran, dan layanan administrasi madrasah.</p>
        </div>
        <div class="auth-card card">{{ $slot }}</div>
    </section>
</x-layouts.public>
