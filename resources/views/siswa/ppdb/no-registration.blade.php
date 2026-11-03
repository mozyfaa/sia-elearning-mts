<x-layouts.dashboard title="Status Pendaftaran PPDB">
    <x-page-header
        title="Status Pendaftaran PPDB"
        :breadcrumbs="['Dashboard' => route('siswa.dashboard'), 'PPDB' => null]"
    />

    <div class="card p-8 text-center max-w-2xl mx-auto my-8 space-y-5">
        <div class="size-16 mx-auto rounded-full bg-emerald-50 text-primary flex items-center justify-center border border-emerald-100">
            <x-icon name="document-text" class="size-8" />
        </div>

        <div>
            <h3 class="text-xl font-bold text-slate-800">Tidak Ada Pendaftaran PPDB Aktif</h3>
            <p class="mt-2 text-sm text-muted leading-relaxed">
                Akun Anda saat ini tidak memiliki riwayat pendaftaran PPDB daring, atau Anda telah terdaftar sebagai santri aktif di Madrasah Tsanawiyah.
            </p>
        </div>

        <div class="pt-4 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('siswa.dashboard') }}" class="btn-primary">
                <x-icon name="home" class="size-4" />
                <span>Kembali ke Dashboard</span>
            </a>
            <a href="{{ route('siswa.profile') }}" class="btn-secondary">
                <x-icon name="user" class="size-4" />
                <span>Lihat Profil Santri</span>
            </a>
            <a href="{{ route('ppdb.info') }}" class="btn-ghost">
                <span>Informasi PPDB</span>
            </a>
        </div>
    </div>
</x-layouts.dashboard>
