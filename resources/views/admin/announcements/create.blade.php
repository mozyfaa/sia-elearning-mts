<x-layouts.dashboard title="Tulis Berita / Pengumuman Baru">
    <x-page-header
        title="Tulis Berita / Pengumuman Baru"
        :breadcrumbs="['Konten' => null, 'Berita' => route('admin.announcements.index'), 'Tulis' => null]"
    />

    <div class="card max-w-4xl">
        <form method="POST" action="{{ route('admin.announcements.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="md:col-span-2">
                    <x-form-field name="title" label="Judul Informasi" required placeholder="Contoh: Pembukaan PPDB Tahun Ajaran Baru" />
                </div>
                <div>
                    <x-form-field name="category" label="Kategori" type="select" required>
                        <option value="berita" {{ old('category') === 'berita' ? 'selected' : '' }}>Berita</option>
                        <option value="pengumuman" {{ old('category') === 'pengumuman' ? 'selected' : '' }}>Pengumuman</option>
                    </x-form-field>
                </div>
            </div>

            <x-form-field name="excerpt" label="Ringkasan Singkat (Excerpt)" type="textarea" required rows="2" placeholder="Ringkasan 1-2 kalimat untuk kartu pratinjau berita..." />

            <x-form-field name="content" label="Isi Lengkap Artikel" type="textarea" required rows="10" placeholder="Tuliskan isi berita atau pengumuman secara lengkap..." help="Mendukung teks paragraf dan formatting HTML standar." />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                <div>
                    <label class="label">Gambar Sampul (Cover Image)</label>
                    <input type="file" name="image" accept="image/*" class="input text-xs py-1.5">
                    <p class="help">Format: JPG, PNG, WebP (Maks. 2 MB)</p>
                </div>

                <div class="space-y-4">
                    <label class="label">Opsi Publikasi</label>
                    <div class="flex items-center gap-6">
                        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                            <input type="checkbox" name="is_important" value="1" {{ old('is_important') ? 'checked' : '' }} class="rounded border-line text-accent focus:ring-accent">
                            <span class="font-semibold text-accent-dark">Tandai Penting (Emas)</span>
                        </label>

                        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                            <input type="checkbox" name="is_published" value="1" {{ old('is_published', true) ? 'checked' : '' }} class="rounded border-line text-primary focus:ring-primary">
                            <span class="font-semibold text-primary-dark">Langsung Terbitkan</span>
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
                    <span>Simpan & Terbitkan</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
