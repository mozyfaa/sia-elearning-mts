<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Kwitansi Pembayaran SPP</title>
<style>
@page {
    margin:18px 25px
}
body {
    font-family:"DejaVu Sans",sans-serif;
    font-size:8pt;
    color:#172d36;
    line-height:1.25
}
h1 {
    font-size:12pt;
    text-align:center;
    color:#047857;
    margin:7px 0
}
.number {
    text-align:center;
    font-weight:bold;
    margin:5px 0 9px
}
table {
    width:100%;
    border-collapse:collapse
}
.identity td {
    padding:2px
}
.items {
    margin:9px 0
}
.items th {
    background:#ecfdf5;
    text-align:left
}
.items th,.items td {
    padding:4px 6px;
    border-bottom:1px solid #cbd5e1
}
.right {
    text-align:right
}
.sign {
    page-break-inside:avoid
}
.foot {
    font-size:7pt;
    color:#52616b;
    margin-top:10px
}
thead {
    display:table-header-group
}
tr {
    page-break-inside:avoid
}
</style>
</head>
<body>
@include('pdf.partials.school-header')
<h1>KWITANSI PEMBAYARAN SPP</h1>
<p class="number">{{ $sppPayment->receipt_number }}</p>
<table class="identity">
<tr>
<td>Nama: {{ $sppPayment->student->full_name }}</td>
<td>NIS: {{ $sppPayment->student->nis }}</td>
</tr>
<tr>
<td>Kelas Saat Dicetak: {{ $sppPayment->student->classroom->name }}</td>
<td>Tanggal Bayar: {{ $sppPayment->paid_at->locale('id')->translatedFormat('j F Y') }}</td>
</tr>
<tr>
<td>Metode: {{ $sppPayment->method->label() }}</td>
<td>Petugas: {{ $sppPayment->receiver?->name ?? '-' }}</td>
</tr>
</table>
<table class="items">
<thead>
<tr>
<th>Bulan / Tahun Tagihan</th>
<th class="right">Nominal</th>
</tr>
</thead>
<tbody>
@foreach($sppPayment->bills as $bill)<tr>
<td>{{ $bill->month_name }} {{ $bill->year }}</td>
<td class="right">Rp {{ number_format($bill->amount,0,',','.') }}</td>
</tr>@endforeach
<tr>
<td>
<strong>Total Pembayaran</strong>
</td>
<td class="right">
<strong>Rp {{ number_format($sppPayment->total_amount,0,',','.') }}</strong>
</td>
</tr>
</tbody>
</table>
@if($sppPayment->note)<p>Catatan: {{ $sppPayment->note }}</p>@endif
<table class="sign">
<tr>
<td style="width:45%">Petugas Penerima<br>
<br>
<br>{{ $sppPayment->receiver?->name ?? '-' }}</td>
<td style="text-align:center">Bendahara<br>
<br>
<span style="color:#94a3b8">Stempel</span>
<br>{{ $school->treasurer_name ?: 'Nama bendahara belum tersedia' }}</td>
</tr>
</table>
<p class="foot">Simpan kwitansi ini sebagai bukti pembayaran yang sah.<br>Dicetak {{ now()->locale('id')->translatedFormat('j F Y H:i') }} WIB.</p>
</body>
</html>
