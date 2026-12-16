<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Keluar Barang GMIS</title>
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

        .company-desc {
            font-size: 12px;
            margin-top: -4px;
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
            vertical-align: top;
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

        .signature {
            margin-top: 50px;
            margin-right: -60px;
            text-align: right;
            line-height: 1.2;
        }

        .sig-title {
            font-size: 12px;
            margin-right: 120px;
            margin-bottom: -55px;
        }

        .sig-image {
            width: 220px;
            margin-right: 60px;
            margin-top: -35px;
            margin-bottom: -45px;
            display: block;
        }

        .sig-name {
            font-weight: bold;
            font-size: 12px;
            margin-right: 60px;
            margin-bottom: 2px;
        }

        .sig-role {
            margin-right: 130px;
            font-size: 12px;
        }

        .footer {
            margin-top: 120px;
            text-align: center;
            margin-left: -35px;
            margin-right: -35px;
            width: calc(100% + 70px);
            page-break-inside: avoid;
        }

        .footer p {
            font-size: 10px;
            padding: 0 20px;
            text-align: right;
            opacity: 0.65;
        }

        hr {
            border: 0;
            border-top: 1px solid #000;
            margin: 10px 0 20px 0;
        }
    </style>
</head>
<body>
    <div class="watermark">
        <img src="{{ public_path('images/watermark-gmis.png') }}" alt="Watermark">
    </div>

    <table class="header-table">
        <tr>
            <td width="90">
                <img src="{{ public_path('images/cut-logo-gmis.png') }}" width="80" alt="Logo GMIS">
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
            <td width="30">Nomor</td>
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
        Bersama ini, kami PT. Global Media Inti Semesta bermaksud akan mengeluarkan perangkat pada hari
        <b>{{ $tanggal_keluar }}</b> di rack <b>{{ $rack }}</b>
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

    <p style="margin-top: 20px; text-align: justify;">
        Demikian surat keterangan keluar barang ini kami buat sesuai dengan data yang kami miliki.
        Atas perhatian dan kerjasamanya kami ucapkan terima kasih.
    </p>

    <div class="signature">
        <div class="sig-title">Hormat kami,</div>
        <img src="{{ public_path('images/gmis-bravo.png') }}" class="sig-image" alt="Tanda Tangan">
        <div class="sig-name">Bravo Drajat Niti Totowbowo</div>
        <div class="sig-role">Direktur</div>
    </div>

    <div class="footer">
        <p>
            RUKO NIAGA PURI JAYA<br>
            Jl. Taman Merpati Puri Jaya Blok AE No. 2 – 3<br>
            Kel. Sukamantri / Kec. Pasar Kemis<br>
            TANGERANG – BANTEN 15560<br>
            Office Phone. (+62-21) 22359292 - 22359230 HP (+62) 812 8706 7753<br>
            Email. info@gmis.net.id
        </p>
    </div>
</body>
</html>