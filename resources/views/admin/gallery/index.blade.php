<x-layouts.dashboard title="Galeri Foto Kegiatan">
    <x-page-header
        title="Galeri Foto Kegiatan"
        :breadcrumbs="['Konten' => null, 'Galeri' => null]"
    />

    <!-- Upload Form Card -->
    <div class="card p-6 mb-8">
        <h3 class="text-base font-bold text-ink mb-4 border-b border-line pb-2">
            Unggah Foto Galeri Baru
        </h3>
        <form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
            @csrf
            <div class="sm:col-span-2">
                <x-form-field name="title" label="Judul / Keterangan Foto" required placeholder="Contoh: Ekstrakurikuler Pramuka Santri" />
            </div>
            <div>
                <label class="label">Pilih Foto <span class="text-danger">*</span></label>
                <input type="file" name="image" accept="image/*" required class="input text-xs py-1.5">
            </div>
            <div>
                <button type="submit" class="btn-primary w-full py-2.5">
                    <x-icon name="arrow-up-tray" class="size-4" />
                    <span>Unggah Foto</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Gallery Grid -->
    @if($gallery->isEmpty())
        <x-empty-state
            icon="photo"
            title="Belum Ada Foto Galeri"
            description="Unggah foto dokumentasi kegiatan santri madrasah menggunakan form di atas."
        />
    @else
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            @foreach($gallery as $item)
                <div class="card p-3 flex flex-col justify-between bg-white" x-data="{ editing: false }">
                    <div class="relative aspect-square rounded-xl overflow-hidden bg-slate-100 mb-3 border border-line">
                        @if($item->image && file_exists(public_path('storage/' . $item->image)))
                            <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->title }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center bg-secondary text-primary">
                                <x-icon name="photo" class="size-8" />
                            </div>
                        @endif
                    </div>

                    <!-- View Mode -->
                    <div x-show="!editing">
                        <h4 class="font-bold text-xs text-ink line-clamp-2" title="{{ $item->title }}">{{ $item->title }}</h4>
                        <div class="mt-2 flex items-center justify-between border-t border-line pt-2">
                            <span class="text-[11px] text-muted">Urutan: {{ $item->sort_order }}</span>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="editing = true" class="btn-ghost p-1 text-muted hover:text-primary" title="Ubah">
                                    <x-icon name="pencil" class="size-3.5" />
                                </button>
                                <form method="POST" action="{{ route('admin.gallery.destroy', $item) }}" onsubmit="return confirm('Hapus foto ini dari galeri?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost p-1 text-danger hover:bg-danger-soft" title="Hapus">
                                        <x-icon name="trash" class="size-3.5" />
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Mode -->
                    <div x-show="editing" style="display: none;">
                        <form method="POST" action="{{ route('admin.gallery.update', $item) }}" class="space-y-2">
                            @csrf
                            @method('PUT')
                            <input type="text" name="title" value="{{ $item->title }}" class="input text-xs py-1 px-2" required>
                            <input type="number" name="sort_order" value="{{ $item->sort_order }}" placeholder="Urutan" class="input text-xs py-1 px-2">
                            <div class="flex items-center justify-end gap-1 pt-1">
                                <button type="button" @click="editing = false" class="btn-ghost text-[11px] py-1 px-2">Batal</button>
                                <button type="submit" class="btn-primary text-[11px] py-1 px-2">Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $gallery->links() }}
        </div>
    @endif
</x-layouts.dashboard>
