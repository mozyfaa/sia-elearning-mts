@foreach([
    'Data Calon Siswa'=>['full_name'=>'Nama Lengkap','nisn'=>'NISN (10 digit)','nik'=>'NIK (16 digit)','family_card_number'=>'Nomor KK (16 digit)','birth_place'=>'Tempat Lahir','birth_date'=>'Tanggal Lahir','address'=>'Alamat','phone'=>'Nomor Telepon'],
    'Asal Sekolah'=>['previous_school'=>'Sekolah Asal','graduation_year'=>'Tahun Lulus','report_average'=>'Rata-rata Rapor (opsional)'],
    'Orang Tua / Wali'=>['father_name'=>'Nama Ayah','father_job'=>'Pekerjaan Ayah','mother_name'=>'Nama Ibu','mother_job'=>'Pekerjaan Ibu','guardian_name'=>'Nama Wali (opsional)','guardian_phone'=>'Telepon Wali']
] as $group=>$fields)
<section class="card"><h2 class="mb-5 text-lg font-semibold">{{ $group }}</h2><div class="grid gap-5 md:grid-cols-2">
@foreach($fields as $name=>$label)
    @php
        $type = match($name){'birth_date'=>'date','report_average','graduation_year'=>'number','address'=>'textarea',default=>'text'};
        $value = $registration?->$name;
        if($name==='birth_date') $value=$value?->format('Y-m-d');
        $required=!in_array($name,['report_average','guardian_name']);
    @endphp
    <x-form-field :name="$name" :label="$label" :type="$type" :value="$value" :required="$required" :step="$name === 'report_average' ? '0.01' : null" />
@endforeach
@if($group==='Data Calon Siswa')<x-form-field name="gender" label="Jenis Kelamin" type="select" required><option value="">Pilih jenis kelamin</option>@foreach(\App\Enums\Gender::cases() as $gender)<option value="{{ $gender->value }}" @selected(old('gender',$registration?->gender?->value)===$gender->value)>{{ $gender->label() }}</option>@endforeach</x-form-field>@endif
</div></section>
@endforeach
