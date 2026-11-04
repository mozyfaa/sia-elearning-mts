<x-layouts.dashboard title="Laporan Administrasi">
<x-page-header title="Laporan Administrasi" />
<div class="grid gap-5 sm:grid-cols-2">
@foreach(['payments'=>'Rekap Pembayaran SPP','arrears'=>'Tunggakan SPP','ppdb'=>'Rekap Pendaftar PPDB','students'=>'Laporan Per Siswa'] as $name=>$label)
<a class="card block hover:border-primary" href="{{ route('admin.reports.'.$name) }}"><h2 class="text-lg font-semibold text-primary">{{ $label }}</h2><p class="help">Buka laporan dan unduh Excel sesuai filter.</p></a>
@endforeach</div>
</x-layouts.dashboard>
