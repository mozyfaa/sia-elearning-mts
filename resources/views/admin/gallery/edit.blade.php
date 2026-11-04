<x-layouts.dashboard title="Ubah Foto Galeri">
    <x-page-header title="Ubah Foto & Urutan Galeri" />
    @include('admin.content.errors')
    <div class="card">@include('admin.gallery.form', ['item'=>$gallery])</div>
</x-layouts.dashboard>
