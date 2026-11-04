<x-layouts.dashboard title="Profil Sekolah">
    <x-page-header title="Pengaturan Profil Madrasah" />
    @include('admin.content.errors')
    @if(!$school->exists)<p class="card-highlight mb-6 text-sm">Profil belum tersedia. Lengkapi informasi resmi madrasah untuk membuat konfigurasi pertama.</p>@endif
    <form method="POST" action="{{ route('admin.school-profile.update') }}" enctype="multipart/form-data" class="space-y-6" x-data="{ submitting: false }" @submit="submitting = true">
        @csrf @method('PUT')
        <section class="card"><h2 class="mb-6 text-lg font-semibold">Identitas Resmi</h2><div class="grid gap-5 md:grid-cols-2">
            @foreach(['name'=>['Nama Madrasah',150], 'official_name'=>['Nama Resmi',200], 'npsn'=>['NPSN',20], 'school_status'=>['Status Sekolah',50], 'accreditation'=>['Akreditasi',10], 'treasurer_name'=>['Nama Bendahara',150]] as $name=>[$label,$length])<x-form-field :name="$name" :label="$label" :value="$school->$name" :maxlength="$length" required />@endforeach
            <x-form-field name="founded_date" label="Tanggal Pendirian" type="date" :value="$school->founded_date?->format('Y-m-d')" />
            <x-form-field name="accreditation_sk" label="Nomor SK Akreditasi" :value="$school->accreditation_sk" maxlength="100" />
        </div></section>
        <section class="card space-y-5"><h2 class="text-lg font-semibold">Kontak & Layanan</h2><x-form-field name="address" label="Alamat Lengkap" type="textarea" :value="$school->address" required rows="3" />
            <div class="grid gap-5 md:grid-cols-2"><x-form-field name="email" label="Email" type="email" :value="$school->email" maxlength="150" required /><x-form-field name="phone" label="Telepon" :value="$school->phone" maxlength="30" required /><x-form-field name="service_hours" label="Jam Layanan" :value="$school->service_hours" maxlength="150" required /></div>
            <div class="grid gap-5 md:grid-cols-3">@foreach(['facebook'=>'Facebook','instagram'=>'Instagram','youtube'=>'YouTube'] as $key=>$label)<div><label for="social-{{ $key }}" class="label">{{ $label }}</label><input id="social-{{ $key }}" name="social_links[{{ $key }}]" type="url" value="{{ old('social_links.'.$key, $school->social_links[$key] ?? '') }}" class="input" maxlength="2048" placeholder="https://"><x-input-error :messages="$errors->get('social_links.'.$key)" /></div>@endforeach</div>
        </section>
        <section class="card space-y-5"><h2 class="text-lg font-semibold">Kepala Madrasah & Profil Lembaga</h2><x-form-field name="headmaster_name" label="Nama Kepala Madrasah" :value="$school->headmaster_name" maxlength="150" required />
            @foreach(['welcome_message'=>'Sambutan Kepala Madrasah', 'history'=>'Sejarah', 'vision'=>'Visi', 'mission'=>'Misi'] as $name=>$label)<x-form-field :name="$name" :label="$label" type="textarea" :value="$school->$name" required rows="5" />@endforeach
        </section>
        <section class="card space-y-5"><h2 class="text-lg font-semibold">Informasi PPDB</h2><x-form-field name="ppdb_requirements" label="Persyaratan PPDB" type="textarea" :value="$school->ppdb_requirements" required rows="5" /><x-form-field name="ppdb_flow" label="Alur PPDB" type="textarea" :value="$school->ppdb_flow" required rows="5" /></section>
        <section class="card"><h2 class="mb-6 text-lg font-semibold">Gambar Publik</h2><div class="grid gap-6 md:grid-cols-3">@foreach(['logo'=>'Logo Madrasah','headmaster_photo'=>'Foto Kepala Madrasah','org_structure_image'=>'Struktur Organisasi'] as $name=>$label) @include('admin.content.image-field', ['name'=>$name,'label'=>$label,'current'=>$school->$name]) @endforeach</div></section>
        <div class="flex justify-end"><x-primary-button x-bind:disabled="submitting">Simpan Profil Madrasah</x-primary-button></div>
    </form>
</x-layouts.dashboard>
