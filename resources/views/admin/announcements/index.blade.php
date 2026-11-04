<x-layouts.dashboard title="Berita & Pengumuman">
    <x-page-header title="Berita & Pengumuman"><x-slot:actions><a href="{{ route('admin.announcements.create') }}" class="btn-primary"><x-icon name="pencil" />Tulis Berita</a></x-slot:actions></x-page-header>
    <form method="GET" class="card mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div><label for="search" class="label">Cari Judul</label><input id="search" name="search" value="{{ $search }}" class="input" maxlength="255"></div>
        <div><label for="category" class="label">Kategori</label><select id="category" name="category" class="input"><option value="">Semua Kategori</option>@foreach(\App\Enums\AnnouncementCategory::cases() as $option)<option value="{{ $option->value }}" @selected($category === $option)>{{ $option->label() }}</option>@endforeach</select></div>
        <div><label for="publication" class="label">Status</label><select id="publication" name="publication" class="input"><option value="">Semua Status</option>@foreach(['draft'=>'Draf','published'=>'Terbit','scheduled'=>'Terjadwal'] as $value=>$label)<option value="{{ $value }}" @selected($publication === $value)>{{ $label }}</option>@endforeach</select></div>
        <div class="flex items-end gap-2"><button class="btn-primary">Filter</button><a href="{{ route('admin.announcements.index') }}" class="btn-ghost">Atur Ulang</a></div>
    </form>
    <x-data-table :paginator="$announcements" emptyTitle="Belum ada berita" emptyDescription="Tambahkan berita atau ubah filter untuk melihat data.">
        <thead><tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Penulis</th><th>Aksi</th></tr></thead><tbody>
        @foreach($announcements as $item)
            <tr><td><p class="font-semibold">{{ $item->title }}</p><p class="mt-1 text-xs text-muted">{{ $item->slug }}</p>@if($item->is_important)<x-status-badge type="important" status="important" />@endif</td>
                <td>{{ $item->category->label() }}</td><td>@if(!$item->is_published)<span class="badge-warning">Draf</span>@elseif($item->published_at?->isFuture())<span class="badge-info">Terjadwal</span>@elseif($item->published_at)<span class="badge-success">Terbit</span>@else<span class="badge-warning">Tanggal belum diatur</span>@endif<p class="mt-2 text-xs text-muted">{{ $item->published_at?->locale('id')->translatedFormat('j F Y H:i') }}</p></td><td>{{ $item->author->name }}</td>
                <td><div class="flex flex-wrap gap-2"><a href="{{ route('admin.announcements.edit', $item) }}" class="btn-outline">Ubah</a>@if($item->is_published && $item->published_at && !$item->published_at->isFuture())<a href="{{ route('news.detail', $item->slug) }}" class="btn-ghost">Lihat</a>@endif
                    <form id="delete-news-{{ $item->id }}" method="POST" action="{{ route('admin.announcements.destroy', $item) }}" x-data="{ submitting: false }" @submit="submitting = true">@csrf @method('DELETE')<button type="button" class="btn-ghost text-danger" :disabled="submitting" @click="$dispatch('open-modal', { name: 'delete-news', form: 'delete-news-{{ $item->id }}' })">Hapus</button></form>
                </div></td></tr>
        @endforeach
        </tbody>
    </x-data-table>
    <x-confirm-modal name="delete-news" title="Hapus Artikel?" message="Artikel akan dihapus dari dashboard dan portal publik. Tindakan ini tidak dapat dibatalkan." confirmText="Ya, Hapus Artikel" />
</x-layouts.dashboard>
