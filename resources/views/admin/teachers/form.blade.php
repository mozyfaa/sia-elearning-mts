<x-layouts.dashboard title="Data Guru">
<x-page-header title="Profil Guru" />
@include('admin.content.errors')
<form method="POST" enctype="multipart/form-data" action="{{ $teacher->exists ? route('admin.teachers.update',$teacher) : route('admin.teachers.store') }}" class="card space-y-5" x-data="{ submitting:false }" @submit="submitting=true">
@csrf @if($teacher->exists) @method('PUT') @endif
<x-form-field name="user_id" label="Akun Guru" type="select" required><option value="">Pilih akun guru yang sudah tersedia</option>@foreach($users as $account)<option value="{{ $account->id }}" @selected(old('user_id',$teacher->user_id)==$account->id)>{{ $account->name }}</option>@endforeach</x-form-field>
<div class="grid gap-5 md:grid-cols-2">@foreach(['nip'=>'NIP','subject'=>'Mata Pelajaran','phone'=>'Telepon','position'=>'Jabatan'] as $name=>$label)<x-form-field :name="$name" :label="$label" :value="$teacher->$name" />@endforeach</div>
@include('admin.content.image-field',['name'=>'photo','label'=>'Foto Guru','current'=>$teacher->photo])
<input type="hidden" name="show_on_profile" value="0"><label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="show_on_profile" value="1" @checked(old('show_on_profile',$teacher->show_on_profile))>Tampilkan pada profil publik</label>
<div class="flex gap-3"><x-primary-button x-bind:disabled="submitting">Simpan Profil Guru</x-primary-button><a href="{{ route('admin.teachers.index') }}" class="btn-ghost">Batal</a></div>
</form></x-layouts.dashboard>
