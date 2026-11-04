<x-layouts.dashboard title="Ubah Biodata PPDB">
<x-page-header title="Ubah Biodata Pendaftaran" />
@include('admin.content.errors')
<form method="POST" action="{{ route('siswa.ppdb.update-biodata') }}" class="space-y-6" x-data="{submitting:false}" @submit="submitting=true">@csrf @method('PUT')
@include('siswa.ppdb.biodata-fields')
<div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"><a href="{{ route('siswa.ppdb.index') }}" class="btn-ghost">Batal</a><x-primary-button x-bind:disabled="submitting">Simpan Biodata</x-primary-button></div>
</form></x-layouts.dashboard>
