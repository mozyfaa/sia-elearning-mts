<x-layouts.public title="Pendaftaran PPDB" metaDescription="Formulir pendaftaran peserta didik baru madrasah.">
<section class="public-banner bg-primary-dark py-12 text-white"><div class="mx-auto max-w-4xl px-4"><p class="mb-3 text-sm">{{ $activeWave->name }} · {{ $activeWave->academicYear->name }}</p><h1 class="text-2xl font-bold md:text-3xl">Pendaftaran Peserta Didik Baru</h1><p class="mt-4 text-white/80">Lengkapi biodata dan akun untuk melanjutkan pengunggahan berkas.</p></div></section>
<div class="mx-auto max-w-4xl px-4 py-12">
@include('admin.content.errors')
<form method="POST" action="{{ route('ppdb.register.store') }}" class="ppdb-form space-y-6" x-data="{submitting:false}" @submit="submitting=true">
@csrf
<div class="card"><h2 class="mb-5 text-lg font-semibold text-primary-dark">Pilihan Jalur</h2><x-form-field name="ppdb_track_id" label="Jalur Pendaftaran" type="select" required><option value="">Pilih jalur</option>@foreach($tracks as $track)<option value="{{ $track->id }}" @selected(old('ppdb_track_id')==$track->id)>{{ $track->name }}{{ $track->requires_kip ? ' — KIP wajib' : '' }}</option>@endforeach</x-form-field><p class="help">Pilih jalur sesuai persyaratan. Pendaftaran mengikuti gelombang yang sedang dibuka.</p></div>
@include('siswa.ppdb.biodata-fields',['registration'=>null])
<section class="card"><h2 class="mb-5 text-lg font-semibold">Akun Pendaftar</h2><div class="grid gap-5 md:grid-cols-2"><x-form-field name="email" label="Email" type="email" required autocomplete="email" /><x-form-field name="password" label="Kata Sandi" type="password" required autocomplete="new-password" help="Minimal 8 karakter." /><x-form-field name="password_confirmation" label="Konfirmasi Kata Sandi" type="password" required autocomplete="new-password" /></div></section>
<button class="btn-accent w-full sm:w-auto" :disabled="submitting"><span x-show="!submitting">Daftar PPDB</span><span x-cloak x-show="submitting">Menyimpan…</span></button>
</form></div></x-layouts.public>
