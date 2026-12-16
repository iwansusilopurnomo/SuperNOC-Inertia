<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Masuk Barang {{ $company }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            margin: 20px 35px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .company-name {
            font-size: 25px;
            font-weight: bold;
            opacity: 0.50;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 3px 0;
            font-size: 12px;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #000;
            padding: 6px;
            font-size: 11px;
            vertical-align: middle;
        }

        .data-table th {
            text-align: center;
            background-color: #f2f2f2;
        }

        .watermark {
            position: fixed;
            top: 55%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.15;
            z-index: -1;
        }

        .watermark img {
            width: 450px;
        }

        .bottom-section {
            page-break-inside: avoid;
            margin-top: {{ count($items) > 5 ? '20px' : '50px' }};
        }

        .signature {
            text-align: right;
            line-height: 1.2;
        }

        .sig-title {
            font-size: 12px;
            margin-right: 60px;
            margin-bottom: -55px;
        }

        .sig-image {
            width: 220px;
            margin: 5px;
            margin-top: -45px;
            margin-bottom: -45px;
            margin-right: -20px;
            display: block;
        }

        .sig-name {
            font-weight: bold;
            font-size: 12px;
        }

        .sig-role {
            margin-right: 60px;
            font-size: 12px;
        }

        .footer {
            margin-top: {{ count($items) > 5 ? '30px' : '70px' }};
            text-align: right;
            margin-bottom: -85px;
            margin-left: -35px;
            margin-right: -35px;
            width: calc(100% + 70px);
        }

        .footer p {
            font-size: 9px;
            line-height: 1.3;
            padding: 0 40px;
            opacity: 0.65;
            margin: 0;
        }

        hr {
            border: 0;
            border-top: 1px solid #000;
            margin: 10px 0 20px 0;
        }

        .data-table tr {
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <div class="watermark">
        <img src="{{ public_path('images/watermark-gmis.png') }}">
    </div>

    <table class="header-table">
        <tr>
            <td width="90">
                <img src="{{ public_path('images/cut-logo-gmis.png') }}" width="80">
            </td>
            <td>
                <div class="company-name">PT. GLOBAL MEDIA INTI SEMESTA</div>
            </td>
        </tr>
    </table>

    <hr>
    
    <p style="text-align:right; margin-bottom: 20px;">
        Tangerang, {{ $tanggalSurat }}
    </p>

    <table class="info-table">
        <tr>
            <td width="60">Nomor</td>
            <td>: {{ $nomorSurat }}</td>
        </tr>
        <tr>
            <td>Perihal</td>
            <td>: {{ $perihal }}</td>
        </tr>
    </table>

    <br>

    <p style="text-align: justify;">
        Dengan hormat,<br>
        Bersama ini, kami PT. Global Media Inti Semesta bermaksud akan memasukkan perangkat pada hari
        <b>{{ $tanggal_masuk }}</b> di rack <b>{{ $rack }}</b>
        dengan data-data sebagai berikut:
    </p>

    <table class="data-table">
        <thead>
            <tr>
                <th width="30">No</th>
                <th>Nama Perangkat</th>
                <th>Seri Perangkat</th>
                <th>Serial Number</th>
                <th width="50">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $i => $item)
            <tr>
                <td align="center">{{ $i + 1 }}</td>
                <td align="center">{{ $item['nama'] }}</td>
                <td align="center">{{ $item['seri'] }}</td>
                <td align="center">{{ $item['sn'] }}</td>
                <td align="center">{{ $item['jumlah'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin-top: 15px; text-align: justify;">
        Demikian surat keterangan masuk barang ini kami buat sesuai dengan data yang kami miliki.
        Atas perhatian dan kerjasamanya kami ucapkan terima kasih.
    </p>

    <div class="bottom-section">
        <div class="signature">
            <div class="sig-title">Hormat kami,</div>
            <img src="{{ public_path('images/gmis-bravo.png') }}" class="sig-image">
            <div class="sig-name">Bravo Drajat Niti Totowbowo</div>
            <div class="sig-role">Direktur</div>
        </div>

        <div class="footer">
            <p>
                RUKO NIAGA PURI JAYA<br>
                Jl. Taman Merpati Puri Jaya Blok AE No. 2 – 3<br>
                Kel. Sukamantri / Kec. Pasar Kemis, TANGERANG – BANTEN 15560<br>
                Office Phone. (+62-21) 22359292 - 22359230 HP (+62) 812 8706 7753<br>
                Email. info@gmis.net.id
            </p>
        </div>
    </div>
</body>
</html>