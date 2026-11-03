<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi Pembayaran SPP - {{ $sppPayment->receipt_number }}</title>
    <style>
        @page {
            size: a5 landscape;
            margin: 1.2cm 1.5cm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10pt;
            color: #1f2937;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }
        .header {
            width: 100%;
            margin-bottom: 12px;
            border-bottom: 3px double #047857;
            padding-bottom: 8px;
        }
        .header table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-logo {
            width: 65px;
            vertical-align: middle;
            text-align: center;
        }
        .header-logo img {
            width: 55px;
            height: auto;
        }
        .header-text {
            text-align: center;
            vertical-align: middle;
        }
        .header-text h1 {
            font-size: 14pt;
            font-weight: bold;
            color: #047857;
            margin: 0 0 2px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header-text h2 {
            font-size: 11pt;
            font-weight: bold;
            color: #111827;
            margin: 0 0 2px 0;
        }
        .header-text p {
            font-size: 8pt;
            color: #4b5563;
            margin: 0;
        }
        .title-box {
            text-align: center;
            margin: 10px 0 15px 0;
        }
        .title-box h3 {
            font-size: 12pt;
            font-weight: bold;
            color: #047857;
            text-decoration: underline;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }
        .title-box .receipt-no {
            font-size: 9pt;
            font-family: monospace;
            font-weight: bold;
            color: #374151;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9pt;
        }
        .info-table td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 9pt;
        }
        .items-table th {
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 5px 8px;
            text-align: left;
            font-weight: bold;
        }
        .items-table td {
            border: 1px solid #e5e7eb;
            padding: 4px 8px;
        }
        .items-table .text-right {
            text-align: right;
        }
        .items-table .text-center {
            text-align: center;
        }
        .total-row td {
            background-color: #f9fafb;
            font-weight: bold;
            border-top: 2px solid #047857;
        }
        .terbilang-box {
            background-color: #f0fdf4;
            border: 1px dashed #059669;
            padding: 6px 10px;
            font-size: 8.5pt;
            font-style: italic;
            color: #065f46;
            margin-bottom: 14px;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 8.5pt;
        }
        .signature-table td {
            width: 50%;
            vertical-align: top;
            text-align: center;
        }
        .signature-space {
            height: 48px;
        }
        .footer-note {
            margin-top: 15px;
            font-size: 7.5pt;
            color: #6b7280;
            text-align: center;
            font-style: italic;
            border-top: 1px solid #f3f4f6;
            padding-top: 4px;
        }
    </style>
</head>
<body>

    <!-- KOP MADRASAH -->
    <div class="header">
        <table>
            <tr>
                <td class="header-logo">
                    @if($school && $school->logo && file_exists(public_path('storage/' . $school->logo)))
                        <img src="{{ public_path('storage/' . $school->logo) }}" alt="Logo">
                    @endif
                </td>
                <td class="header-text">
                    <h1>{{ $school->name ?? 'MTs SA RAUDHOTUT THOLIBIN KEMBARAN' }}</h1>
                    <h2>STATUS TERAKREDITASI {{ $school->accreditation ?? 'B' }} (NPSN: {{ $school->npsn ?? '20363426' }})</h2>
                    <p>{{ $school->address ?? 'Jl. Pesantren RT 02 RW 07, Desa Dukuhwaluh, Kecamatan Kembaran, Kabupaten Banyumas, Jawa Tengah' }} &bull; Telp: {{ $school->phone ?? '081228491234' }} &bull; Email: {{ $school->email ?? 'info@mtssaraudhotuttholibin.sch.id' }}</p>
                </td>
            </tr>
        </table>
    </div>

    <!-- JUDUL KWITANSI -->
    <div class="title-box">
        <h3>KWITANSI PEMBAYARAN SPP</h3>
        <div class="receipt-no">NO: {{ $sppPayment->receipt_number }}</div>
    </div>

    <!-- IDENTITAS SANTRI -->
    <table class="info-table">
        <tr>
            <td style="width: 15%; font-weight: bold;">Nama Santri</td>
            <td style="width: 2%;">:</td>
            <td style="width: 38%; font-weight: bold; color: #111827;">{{ $sppPayment->student->full_name }}</td>

            <td style="width: 18%; font-weight: bold;">Tanggal Bayar</td>
            <td style="width: 2%;">:</td>
            <td style="width: 25%;">{{ $sppPayment->paid_at ? $sppPayment->paid_at->translatedFormat('d F Y') : '-' }}</td>
        </tr>
        <tr>
            <td style="font-weight: bold;">NIS / NISN</td>
            <td>:</td>
            <td>{{ $sppPayment->student->nis }} / {{ $sppPayment->student->nisn ?? '-' }}</td>

            <td style="font-weight: bold;">Metode Pembayaran</td>
            <td>:</td>
            <td style="text-transform: uppercase; font-weight: bold;">{{ $sppPayment->method->label() }}</td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Kelas</td>
            <td>:</td>
            <td>Kelas {{ $sppPayment->student->classroom->name ?? '-' }} (Tingkat {{ $sppPayment->student->classroom->grade_level ?? '-' }})</td>

            <td style="font-weight: bold;">Tahun Ajaran</td>
            <td>:</td>
            <td>{{ $sppPayment->student->entryAcademicYear->name ?? '-' }}</td>
        </tr>
    </table>

    <!-- TABEL RINCIAN BULAN DIBAYAR -->
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 8%;">No</th>
                <th>Rincian Pembayaran SPP</th>
                <th class="text-center" style="width: 20%;">Tahun</th>
                <th class="text-right" style="width: 25%;">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sppPayment->bills as $index => $bill)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>SPP Bulan <strong>{{ $bill->month_name }}</strong></td>
                    <td class="text-center">{{ $bill->year }}</td>
                    <td class="text-right">Rp {{ number_format($bill->amount, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="3" class="text-right" style="font-size: 10pt; color: #047857;">TOTAL PEMBAYARAN:</td>
                <td class="text-right" style="font-size: 10pt; color: #047857;">Rp {{ number_format($sppPayment->total_amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <!-- TERBILANG -->
    <div class="terbilang-box">
        <strong>Terbilang:</strong> {{ \App\Services\Terbilang::make($sppPayment->total_amount) }}
    </div>

    <!-- TANDA TANGAN -->
    <table class="signature-table">
        <tr>
            <td>
                Mengetahui,<br>
                <strong>Orang Tua / Wali Santri</strong>
                <div class="signature-space"></div>
                ( .................................................. )
            </td>
            <td>
                {{ $school->city ?? 'Kota' }}, {{ $sppPayment->paid_at ? $sppPayment->paid_at->translatedFormat('d F Y') : now()->translatedFormat('d F Y') }}<br>
                Penerima / Petugas Kasir,
                <div class="signature-space"></div>
                <strong>{{ $sppPayment->receiver->name ?? 'Bendahara Madrasah' }}</strong>
            </td>
        </tr>
    </table>

    <!-- FOOTER -->
    <div class="footer-note">
        * Simpan kwitansi ini sebagai bukti pembayaran SPP yang sah. Dicetak otomatis oleh Sistem Informasi Akademik MTs.
    </div>

</body>
</html>
