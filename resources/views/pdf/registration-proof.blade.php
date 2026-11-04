<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Bukti Pendaftaran PPDB</title>
<style>
@page {
    margin:40px
}
body {
    font-family:"DejaVu Sans",sans-serif;
    font-size:10pt;
    color:#172d36;
    line-height:1.5
}
h1 {
    text-align:center;
    font-size:16pt;
    color:#047857
}
.number {
    text-align:center;
    background:#ecfdf5;
    padding:12px;
    font-size:14pt;
    font-weight:bold
}
table.data {
    width:100%;
    border-collapse:collapse;
    margin:18px 0
}
table.data td {
    padding:8px;
    border-bottom:1px solid #e2e8f0;
    vertical-align:top
}
.label {
    width:31%;
    color:#52616b
}
.note {
    background:#f1f5f9;
    padding:14px;
    margin-top:25px
}
.footer {
    margin-top:35px;
    font-size:8pt;
    color:#52616b
}
</style>
</head>
<body>
@include('pdf.partials.school-header')
<h1>BUKTI PENDAFTARAN PPDB</h1>
<p class="number">{{ $registration->registration_number }}</p>
<table class="data">
@foreach(['Nama Lengkap'=>$registration->full_name,'NISN'=>$registration->nisn,'Jenis Kelamin'=>$registration->gender->label(),'Tempat / Tanggal Lahir'=>$registration->birth_place.', '.$registration->birth_date->locale('id')->translatedFormat('j F Y'),'Sekolah Asal'=>$registration->previous_school,'Tahun Ajaran'=>$registration->academicYear->name,'Gelombang'=>$registration->wave->name,'Jalur'=>$registration->track->name,'Status Pendaftaran'=>$registration->status->label(),'Dikirim'=>$registration->submitted_at->locale('id')->translatedFormat('j F Y H:i')] as $label=>$value)
<tr>
<td class="label">{{ $label }}</td>
<td>{{ $value }}</td>
</tr>@endforeach
</table>
<p class="note">Dokumen ini merupakan bukti pengiriman pendaftaran PPDB. Bukti pendaftaran bukan surat kelulusan atau jaminan penerimaan. Hasil seleksi dapat dilihat melalui dashboard pendaftar.</p>
<p class="footer">Dicetak pada {{ now()->locale('id')->translatedFormat('j F Y H:i') }} WIB.</p>
</body>
</html>
