<x-layouts.dashboard :title="isset($package) ? 'Edit Paket' : 'Tambah Paket'">
    @include('admin.content.errors')
    <x-page-header :title="isset($package) ? 'Edit Paket Tes' : 'Tambah Paket Tes'" :breadcrumbs="['Tes Seleksi PPDB' => route('admin.exams.index'), 'Paket' => null]" />
    <div class="card max-w-2xl"><form method="POST" action="{{ isset($package) ? route('admin.exams.update',$package) : route('admin.exams.store') }}" class="space-y-5" x-data="{ submitting:false }" @submit="submitting=true">
        @csrf @isset($package) @method('PUT') @endisset
        @if(!isset($package)) <input type="hidden" name="request_id" value="{{ old('request_id', (string) \Illuminate\Support\Str::uuid()) }}"> @endif
        @isset($package) <input type="hidden" name="expected_package_fingerprint" value="{{ old('expected_package_fingerprint', $fingerprint) }}"> @endisset
        <x-form-field name="name" label="Nama paket" :value="old('name', $package->name ?? '')" required />
        <div><label for="description" class="label">Deskripsi</label><textarea id="description" name="description" rows="4" maxlength="5000" class="input">{{ old('description', $package->description ?? '') }}</textarea>@error('description')<p class="error-text">{{ $message }}</p>@enderror</div>
        <div class="flex flex-wrap gap-3"><a class="btn-ghost" href="{{ route('admin.exams.index') }}">Batal</a><button class="btn-primary" :disabled="submitting">Simpan Paket</button></div>
    </form></div>
</x-layouts.dashboard>
