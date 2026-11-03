<x-layouts.dashboard title="Ubah Berita / Pengumuman">
    <x-page-header
        title="Ubah Berita / Pengumuman"
        :breadcrumbs="['Konten' => null, 'Berita' => route('admin.announcements.index'), 'Ubah' => null]"
    />

    <div class="card max-w-4xl">
        <form method="POST" action="{{ route('admin.announcements.update', $announcement) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="md:col-span-2">
                    <x-form-field name="title" label="Judul Informasi" :value="$announcement->title" required />
                </div>
                <div>
                    <x-form-field name="category" label="Kategori" type="select" required>
                        <option value="berita" {{ old('category', $announcement->category->value) === 'berita' ? 'selected' : '' }}>Berita</option>
                        <option value="pengumuman" {{ old('category', $announcement->category->value) === 'pengumuman' ? 'selected' : '' }}>Pengumuman</option>
                    </x-form-field>
                </div>
            </div>

            <x-form-field name="excerpt" label="Ringkasan Singkat (Excerpt)" type="textarea" :value="$announcement->excerpt" required rows="2" />

            <x-form-field name="content" label="Isi Lengkap Artikel" type="textarea" :value="$announcement->content" required rows="10" />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                <div>
                    <label class="label">Gambar Sampul</label>
                    @if($announcement->image)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . $announcement->image) }}" alt="" class="h-24 w-auto rounded-lg border border-line object-cover">
                        </div>
                    @endif
                    <input type="file" name="image" accept="image/*" class="input text-xs py-1.5">
                    <p class="help">Format: JPG, PNG, WebP (Maks. 2 MB). Biarkan kosong jika tidak ingin mengganti.</p>
                </div>

                <div class="space-y-4">
                    <label class="label">Opsi Publikasi</label>
                    <div class="flex items-center gap-6">
                        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                            <input type="checkbox" name="is_important" value="1" {{ old('is_important', $announcement->is_important) ? 'checked' : '' }} class="rounded border-line text-accent focus:ring-accent">
                            <span class="font-semibold text-accent-dark">Tandai Penting (Emas)</span>
                        </label>

                        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                            <input type="checkbox" name="is_published" value="1" {{ old('is_published', $announcement->is_published) ? 'checked' : '' }} class="rounded border-line text-primary focus:ring-primary">
                            <span class="font-semibold text-primary-dark">Status Terbit</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('admin.announcements.index') }}" class="btn-ghost">
                    Batal
                </a>
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    <span>Perbarui Informasi</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
