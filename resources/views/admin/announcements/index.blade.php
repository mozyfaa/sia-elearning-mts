<x-layouts.dashboard title="Berita & Pengumuman">
    <x-page-header
        title="Berita & Pengumuman"
        :breadcrumbs="['Konten' => null, 'Berita' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.announcements.create') }}" class="btn-primary">
                <x-icon name="pencil" class="size-4" />
                <span>Tulis Berita Baru</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Filter Card -->
    <div class="card p-4 mb-6">
        <form method="GET" action="{{ route('admin.announcements.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari judul berita..."
                    class="input text-xs"
                >
            </div>
            <div>
                <select name="category" class="input text-xs">
                    <option value="">Semua Kategori</option>
                    <option value="berita" {{ $category === 'berita' ? 'selected' : '' }}>Berita</option>
                    <option value="pengumuman" {{ $category === 'pengumuman' ? 'selected' : '' }}>Pengumuman</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary text-xs py-2">
                    <x-icon name="magnifying-glass" class="size-4" />
                    <span>Filter</span>
                </button>
                @if($search || $category)
                    <a href="{{ route('admin.announcements.index') }}" class="btn-ghost text-xs py-2">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Data Table -->
    @if($announcements->isEmpty())
        <x-empty-state
            icon="newspaper"
            title="Belum Ada Berita"
            description="Tulis berita atau pengumuman pertama Anda untuk ditampilkan pada portal madrasah."
            actionLabel="Tulis Berita Baru"
            :actionUrl="route('admin.announcements.create')"
        />
    @else
        <div class="card p-0 overflow-hidden">
            <x-data-table :paginator="$announcements">
                <thead>
                    <tr>
                        <th class="w-16">Cover</th>
                        <th>Judul & Ringkasan</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Tanggal Terbit</th>
                        <th class="w-28 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($announcements as $item)
                        <tr>
                            <td>
                                @if($item->image && file_exists(public_path('storage/' . $item->image)))
                                    <img src="{{ asset('storage/' . $item->image) }}" alt="" class="size-12 rounded-lg object-cover border border-line">
                                @else
                                    <div class="size-12 rounded-lg bg-surface flex items-center justify-center text-muted border border-line">
                                        <x-icon name="photo" class="size-5" />
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="font-bold text-ink hover:text-primary">
                                    <a href="{{ route('news.detail', $item->slug) }}" target="_blank">
                                        {{ $item->title }}
                                    </a>
                                </div>
                                <p class="text-xs text-muted line-clamp-1 mt-0.5">{{ $item->excerpt }}</p>
                            </td>
                            <td>
                                <span class="badge badge-info text-xs">{{ $item->category->label() }}</span>
                                @if($item->is_important)
                                    <span class="badge badge-gold text-xs ml-1">Penting</span>
                                @endif
                            </td>
                            <td>
                                @if($item->is_published)
                                    <span class="badge badge-success text-xs">Terbit</span>
                                @else
                                    <span class="badge badge-warning text-xs">Draf</span>
                                @endif
                            </td>
                            <td class="text-xs text-muted">
                                {{ $item->published_at?->format('d M Y H:i') }}
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.announcements.edit', $item) }}" class="btn-ghost p-1.5 text-muted hover:text-primary" title="Ubah Berita">
                                        <x-icon name="pencil" class="size-4" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.announcements.destroy', $item) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus berita ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost p-1.5 text-danger hover:bg-danger-soft" title="Hapus Berita">
                                            <x-icon name="trash" class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        </div>
    @endif
</x-layouts.dashboard>
