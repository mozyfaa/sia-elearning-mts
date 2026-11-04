<x-layouts.dashboard title="Galeri Foto">
    <x-page-header title="Galeri Foto" />
    @include('admin.content.errors')
    <section class="card mb-8"><h2 class="mb-5 text-lg font-semibold">Tambah Foto</h2>@include('admin.gallery.form', ['item'=>new \App\Models\GalleryItem])</section>
    <section><h2 class="mb-5 text-lg font-semibold">Foto Tersimpan</h2><div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($gallery as $item)<article class="card min-w-0"><img src="{{ asset('storage/'.$item->image) }}" alt="{{ $item->title }}" loading="lazy" class="mb-4 aspect-video w-full rounded-xl bg-surface object-cover"><h3 class="font-semibold">{{ $item->title }}</h3><p class="mt-2 text-sm text-muted">Urutan: {{ $item->sort_order }}</p><div class="mt-4 flex flex-wrap gap-2"><a href="{{ route('admin.gallery.edit', $item) }}" class="btn-outline">Ubah Foto / Urutan</a><form id="delete-gallery-{{ $item->id }}" method="POST" action="{{ route('admin.gallery.destroy', $item) }}" x-data="{ submitting: false }" @submit="submitting = true">@csrf @method('DELETE')<button type="button" class="btn-ghost text-danger" :disabled="submitting" @click="$dispatch('open-modal', { name: 'delete-gallery', form: 'delete-gallery-{{ $item->id }}' })">Hapus</button></form></div></article>
        @empty<div class="col-span-full"><x-empty-state icon="photo" title="Belum ada foto galeri" description="Gunakan formulir di atas untuk menambahkan dokumentasi kegiatan madrasah." /></div>@endforelse
    </div>@if($gallery->hasPages())<div class="mt-6">{{ $gallery->links() }}</div>@endif</section>
    <x-confirm-modal name="delete-gallery" title="Hapus Foto?" message="Foto akan dihapus dari galeri dan portal publik. Tindakan ini tidak dapat dibatalkan." confirmText="Ya, Hapus Foto" />
</x-layouts.dashboard>
