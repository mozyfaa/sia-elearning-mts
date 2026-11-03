<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pendaftaran PPDB - {{ $registration->registration_number }}</title>
    <style>
        @page {
            margin: 2cm 2cm;
            size: A4 portrait;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            color: #0f172a;
            font-size: 11pt;
            line-height: 1.5;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo-cell {
            width: 80px;
            text-align: center;
        }
        .logo-img {
            max-width: 75px;
            max-height: 75px;
        }
        .school-title {
            text-align: center;
        }
        .school-name {
            font-size: 16pt;
            font-weight: bold;
            color: #047857;
            text-transform: uppercase;
            margin: 0;
        }
        .school-sub {
            font-size: 9pt;
            color: #475569;
            margin: 2px 0;
        }
        .divider {
            border-top: 3px double #047857;
            margin-bottom: 20px;
        }
        .title-box {
            text-align: center;
            margin-bottom: 20px;
        }
        .doc-title {
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #047857;
            margin-bottom: 6px;
        }
        .reg-number-badge {
            display: inline-block;
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #047857;
            padding: 4px 14px;
            font-weight: bold;
            font-size: 12pt;
            border-radius: 4px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .info-table td {
            padding: 6px 4px;
            font-size: 10pt;
            vertical-align: top;
        }
        .info-table td.label-col {
            width: 32%;
            color: #475569;
        }
        .info-table td.colon-col {
            width: 3%;
            text-align: center;
        }
        .info-table td.val-col {
            width: 65%;
            font-weight: bold;
            color: #0f172a;
        }
        .section-header {
            font-size: 11pt;
            font-weight: bold;
            color: #047857;
            background-color: #ecfdf5;
            padding: 4px 8px;
            margin-top: 15px;
            margin-bottom: 8px;
            border-left: 4px solid #047857;
        }
        .signature-table {
            width: 100%;
            margin-top: 35px;
            border-collapse: collapse;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            font-size: 10pt;
            vertical-align: top;
        }
        .sign-space {
            height: 65px;
        }
        .footer-note {
            margin-top: 30px;
            padding-top: 10px;
            border-top: 1px dashed #cbd5e1;
            font-size: 8pt;
            color: #64748b;
            text-align: center;
            font-style: italic;
        }
    </style>
</head>
<body>
    <!-- KOP SURAT MADRASAH -->
    <table class="header-table">
        <tr>
            <td class="logo-cell">
                @if($school && $school->logo && file_exists(public_path('storage/' . $school->logo)))
                    <img src="{{ public_path('storage/' . $school->logo) }}" class="logo-img" alt="Logo">
                @endif
            </td>
            <td class="school-title">
                <div class="school-name">{{ $school->name ?? 'MTs SA Raudhotut Tholibin Kembaran' }}</div>
                <div class="school-sub">KEMENTERIAN AGAMA REPUBLIK INDONESIA</div>
                <div class="school-sub">{{ $school->address ?? 'Jl. Pesantren RT 02 RW 07, Desa Dukuhwaluh, Kecamatan Kembaran, Kabupaten Banyumas, Jawa Tengah' }}</div>
                <div class="school-sub">Telp: {{ $school->phone ?? '081228491234' }} &bull; Email: {{ $school->email ?? 'info@mtssaraudhotuttholibin.sch.id' }}</div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- JUDUL DOKUMEN & NOMOR PENDAFTARAN -->
    <div class="title-box">
        <div class="doc-title">Tanda Bukti Pendaftaran PPDB Online</div>
        <div class="reg-number-badge">{{ $registration->registration_number }}</div>
    </div>

    <!-- 1. DATA PENDAFTARAN -->
    <div class="section-header">A. INFORMASI PENDAFTARAN</div>
    <table class="info-table">
        <tr>
            <td class="label-col">Tahun Ajaran</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->academicYear->name }}</td>
        </tr>
        <tr>
            <td class="label-col">Gelombang</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->wave->name }}</td>
        </tr>
        <tr>
            <td class="label-col">Jalur Pendaftaran</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->track->name }}</td>
        </tr>
        <tr>
            <td class="label-col">Status Pendaftaran</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->status->label() }}</td>
        </tr>
        <tr>
            <td class="label-col">Waktu Pendaftaran</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->created_at->translatedFormat('d F Y H:i') }} WIB</td>
        </tr>
    </table>

    <!-- 2. BIODATA CALON SANTRI -->
    <div class="section-header">B. BIODATA CALON SANTRI</div>
    <table class="info-table">
        <tr>
            <td class="label-col">Nama Lengkap</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->full_name }}</td>
        </tr>
        <tr>
            <td class="label-col">NISN / NIK</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->nisn }} / {{ $registration->nik }}</td>
        </tr>
        <tr>
            <td class="label-col">Nomor Kartu Keluarga</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->family_card_number }}</td>
        </tr>
        <tr>
            <td class="label-col">Jenis Kelamin</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->gender === 'L' ? 'Laki-laki (Ikhwan)' : 'Perempuan (Akhwat)' }}</td>
        </tr>
        <tr>
            <td class="label-col">Tempat, Tanggal Lahir</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->birth_place }}, {{ $registration->birth_date->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td class="label-col">Sekolah Asal</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->previous_school }} (Lulus {{ $registration->graduation_year }})</td>
        </tr>
        <tr>
            <td class="label-col">Nama Orang Tua / Wali</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->father_name }} & {{ $registration->mother_name }}</td>
        </tr>
        <tr>
            <td class="label-col">Nomor Telepon / HP</td>
            <td class="colon-col">:</td>
            <td class="val-col">{{ $registration->phone }}</td>
        </tr>
    </table>

    <!-- TANDA TANGAN -->
    <table class="signature-table">
        <tr>
            <td>
                Calon Santri / Wali,<br>
                <div class="sign-space"></div>
                ( <strong>{{ $registration->full_name }}</strong> )
            </td>
            <td>
                Jakarta, {{ now()->translatedFormat('d F Y') }}<br>
                Panitia PPDB Madrasah,<br>
                <div class="sign-space"></div>
                ( <strong>Panitia PPDB MTs</strong> )
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini diterbitkan secara otomatis oleh Sistem Informasi Akademik {{ $school->name ?? 'MTs SA Raudhotut Tholibin Kembaran' }} dan merupakan bukti pendaftaran yang sah.
    </div>
</body>
</html>
