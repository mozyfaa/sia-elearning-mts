<x-layouts.dashboard title="Laporan Siswa">
<x-page-header :title="'Laporan '.$student->full_name"><x-slot:actions><a class="btn-outline" href="{{ route('admin.reports.students') }}">Kembali</a><a data-no-page-loader class="btn-primary" href="{{ route('admin.reports.student.export',$student) }}">Export Excel</a></x-slot:actions></x-page-header>
@foreach($sections as $type=>$section)
<section class="card mb-6 min-w-0"><h2 class="mb-3 text-lg font-semibold">{{ match($type){'students'=>'Ringkasan Siswa','bills'=>'Tagihan',default=>'Pembayaran'} }}</h2><p class="mb-4 text-sm text-muted">{{ $section['definition'] }}</p>
<x-data-table :paginator="$section['rows']" emptyTitle="Belum ada data">
<thead><tr>@foreach($section['headings'] as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
<tbody>@foreach($section['rows'] as $row)<tr>@foreach($data->row($type,$row,$filters) as $value)<td>{{ $value }}</td>@endforeach</tr>@endforeach</tbody>
</x-data-table></section>
@endforeach
</x-layouts.dashboard>
