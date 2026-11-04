<form method="POST" action="{{ $item->exists ? route('admin.gallery.update', $item) : route('admin.gallery.store') }}" enctype="multipart/form-data" class="space-y-5" x-data="{ submitting: false }" @submit="submitting = true">
    @csrf @if($item->exists) @method('PUT') @endif
    <div class="grid gap-5 md:grid-cols-2"><x-form-field name="title" label="Judul / Keterangan Foto" :value="$item->title" required maxlength="150" /><x-form-field name="sort_order" label="Urutan Tampil" type="number" :value="$item->sort_order ?? 0" required min="0" max="4294967295" help="Angka yang lebih kecil tampil lebih dahulu." /></div>
    @include('admin.content.image-field', ['name'=>'image','label'=>'Foto Galeri','current'=>$item->image,'required'=>!$item->exists])
    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">@if($item->exists)<a href="{{ route('admin.gallery.index') }}" class="btn-ghost">Batal</a>@endif<x-primary-button x-bind:disabled="submitting">{{ $item->exists ? 'Simpan Perubahan' : 'Tambah Foto' }}</x-primary-button></div>
</form>
