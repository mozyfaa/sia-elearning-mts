<x-layouts.dashboard title="Laporan Administrasi">
<x-page-header title="{{ match($type){'payments'=>'Rekap Pembayaran SPP','arrears'=>'Tunggakan SPP','ppdb'=>'Rekap Pendaftar PPDB',default=>'Laporan Per Siswa'} }}">
<x-slot:actions><a class="btn-outline" href="{{ route('admin.reports.index') }}">Semua Laporan</a>
@if($type!=='students')<a data-no-page-loader class="btn-primary" href="{{ route('admin.reports.'.$type.'.export',$filters) }}">Export Excel</a>@endif</x-slot:actions>
</x-page-header>
@include('admin.content.errors')
<p class="card-highlight mb-5 text-sm leading-relaxed">{{ $definition }} Kelas menggunakan penempatan siswa saat ini.</p>
<form method="GET" action="{{ route('admin.reports.'.$type) }}" class="card mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
@if(in_array($type,['payments','ppdb']))
<x-form-field name="start_date" type="date" label="{{ $type==='payments'?'Tanggal Bayar Awal':'Tanggal Daftar Awal' }}" :value="$filters['start_date']??null" />
<x-form-field name="end_date" type="date" label="{{ $type==='payments'?'Tanggal Bayar Akhir':'Tanggal Daftar Akhir' }}" :value="$filters['end_date']??null" />
@endif
@if($type!=='students')
<x-form-field name="academic_year_id" type="select" label="{{ $type==='ppdb'?'Tahun Ajaran PPDB':'Tahun Ajaran Tagihan' }}"><option value="">Semua Tahun</option>@foreach($years as $year)<option value="{{ $year->id }}" @selected(($filters['academic_year_id']??null)==$year->id)>{{ $year->name }}</option>@endforeach</x-form-field>
@endif
@if($type!=='ppdb')
<x-form-field name="classroom_id" type="select" label="Kelas Saat Ini"><option value="">Semua Kelas</option>@foreach($classrooms as $classroom)<option value="{{ $classroom->id }}" @selected(($filters['classroom_id']??null)==$classroom->id)>{{ $classroom->name }}</option>@endforeach</x-form-field>
@endif
@if($type==='payments')
<x-form-field name="method" type="select" label="Metode"><option value="">Semua Metode</option>@foreach(\App\Enums\SppPaymentMethod::cases() as $method)<option value="{{ $method->value }}" @selected(($filters['method']??null)===$method->value)>{{ $method->label() }}</option>@endforeach</x-form-field>
<x-form-field name="status" type="select" label="Status Transaksi">@foreach(['valid'=>'Sah','void'=>'Dibatalkan','all'=>'Semua Arsip'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['status']??'valid')===$value)>{{ $label }}</option>@endforeach</x-form-field>
@endif
@if($type==='arrears')
<x-form-field name="month" type="number" min="1" max="12" label="Bulan Tagihan (1–12)" :value="$filters['month']??null" />
<x-form-field name="year" type="number" min="1000" max="9999" label="Tahun Kalender Tagihan" :value="$filters['year']??null" />
<x-form-field name="as_of" type="date" label="Tanggal Acuan" :value="$filters['as_of']??today()->toDateString()" />
@endif
@if($type==='ppdb')
<x-form-field name="wave_id" type="select" label="Gelombang"><option value="">Semua Gelombang</option>@foreach($waves as $wave)<option value="{{ $wave->id }}" @selected(($filters['wave_id']??null)==$wave->id)>{{ $wave->name }} · {{ $wave->academicYear->name }}</option>@endforeach</x-form-field>
<x-form-field name="track_id" type="select" label="Jalur"><option value="">Semua Jalur</option>@foreach($tracks as $track)<option value="{{ $track->id }}" @selected(($filters['track_id']??null)==$track->id)>{{ $track->name }}</option>@endforeach</x-form-field>
<x-form-field name="status" type="select" label="Status PPDB"><option value="">Semua Status</option>@foreach(\App\Enums\PpdbRegistrationStatus::cases() as $status)<option value="{{ $status->value }}" @selected(($filters['status']??null)===$status->value)>{{ $status->label() }}</option>@endforeach</x-form-field>
@endif
@if($type==='students')<x-form-field name="search" label="Cari Nama / NIS" :value="$filters['search']??null" />@endif
<div class="flex flex-wrap items-end gap-2"><button class="btn-primary">Terapkan Filter</button><a class="btn-ghost" href="{{ route('admin.reports.'.$type) }}">Reset</a></div>
</form>
<div class="mb-5 grid gap-4 sm:grid-cols-3">@foreach($summary as $label=>$value)<x-stat-card :label="$label" :value="number_format($value,0,',','.')" />@endforeach</div>
<x-data-table :paginator="$rows" emptyTitle="Belum ada data laporan">
<thead><tr>@foreach($headings as $heading)<th>{{ $heading }}</th>@endforeach @if($type==='students')<th>Aksi</th>@endif</tr></thead>
<tbody>@foreach($rows as $row)<tr>@foreach($data->row($type,$row,$filters) as $value)<td>{{ $value }}</td>@endforeach @if($type==='students')<td><a class="btn-outline" href="{{ route('admin.reports.student',$row) }}">Buka Laporan</a></td>@endif</tr>@endforeach</tbody>
</x-data-table>
</x-layouts.dashboard>
