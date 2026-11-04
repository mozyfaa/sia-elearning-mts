@include('admin.content.errors')
<form method="POST" action="{{ $announcement->exists ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}" enctype="multipart/form-data" class="space-y-6" x-data="{ submitting: false }" @submit="submitting = true">
    @csrf
    @if($announcement->exists) @method('PUT') @endif
    <div class="card space-y-5">
        <h2 class="text-lg font-semibold">Isi Berita & Pengumuman</h2>
        <x-form-field name="title" label="Judul" :value="$announcement->title" required maxlength="255" />
        <x-form-field name="slug" label="Slug / Alamat Artikel" :value="$announcement->slug" maxlength="255" help="Huruf kecil, angka, dan tanda hubung. Saat membuat artikel, kosongkan untuk membuat otomatis. Mengubah slug akan mengubah tautan publik." />
        <x-form-field name="excerpt" label="Ringkasan" type="textarea" :value="$announcement->excerpt" required maxlength="500" rows="3" />
        <x-form-field name="content" label="Isi Artikel" type="textarea" :value="$announcement->content" required rows="12" help="Gunakan teks biasa dan baris baru. Kode HTML tidak akan dijalankan di portal publik." />
    </div>
    <div class="card grid gap-6 md:grid-cols-2">
        <x-form-field name="category" label="Kategori" type="select" required>
            @foreach(\App\Enums\AnnouncementCategory::cases() as $option)<option value="{{ $option->value }}" @selected(old('category', $announcement->category?->value) === $option->value)>{{ $option->label() }}</option>@endforeach
        </x-form-field>
        <x-form-field name="published_at" label="Tanggal & Jam Terbit" type="datetime-local" :value="$announcement->published_at?->format('Y-m-d\TH:i')" help="Zona waktu aplikasi. Jika status terbit dicentang dan tanggal kosong, artikel langsung diterbitkan. Tanggal masa depan menjadwalkan artikel." />
        <div class="space-y-3">
            <input type="hidden" name="is_important" value="0"><label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_important" value="1" @checked(old('is_important', $announcement->is_important)) class="size-5 accent-primary"><span>Tandai sebagai informasi penting</span></label>
            <input type="hidden" name="is_published" value="0"><label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $announcement->is_published)) class="size-5 accent-primary"><span>Terbitkan artikel</span></label>
            <p class="help">Hilangkan centang Terbitkan artikel untuk menyimpan sebagai draf atau menarik artikel dari publik.</p>
        </div>
        @include('admin.content.image-field', ['name'=>'image','label'=>'Gambar Artikel','current'=>$announcement->image])
    </div>
    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"><a href="{{ route('admin.announcements.index') }}" class="btn-ghost">Batal</a><x-primary-button x-bind:disabled="submitting">Simpan Artikel</x-primary-button></div>
</form>
