<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Tugas Maintenance GMIS</title>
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
            font-size: 20px;
            margin-top: -10px;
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

        /* SIGNATURE KANAN */
        .signature {
            margin-top: 50px;
            text-align: right;
            line-height: 1.4;
        }

        .sig-title {
            font-size: 12px;
            margin-right: 40px;
            margin-bottom: 8px;
        }

        .sig-image {
            width: 220px;
            margin: 10px auto;
            margin-top: -75px;
            margin-bottom: -45px;
            margin-right: -20px;
            display: block;
        }

        .sig-name {
            font-size: 12px;
        }

        .sig-role {
            margin-right: 60px;
            font-size: 12px;
        }

        .watermark {
            position: fixed;
            top: 55%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.75;
            z-index: -1;
        }

        .watermark img {
            width: 450px;
            opacity: 0.30;
        }

        /* FOOTER FULL WIDTH */
        .footer {
            margin-top: 85px;
            text-align: right;
            opacity: 0.50;
            margin-left: -35px;
            margin-right: -35px;
            width: calc(100% + 70px);
            page-break-inside: avoid;
        }

        .footer img {
            width: 100%;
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
        <img src="{{ public_path('images/watermark-gmis.png') }}">
    </div>
    {{-- HEADER --}}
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
            <td width="30">Nomor</td>
            <td>: {{ $nomorSurat ?? 'Nomor Surat Belum Ditentukan' }}</td>
        </tr>
        <tr>
            <td>Perihal</td>
            <td>: Surat Tugas</td>
        </tr>
    </table>

    <br>

    {{-- ISI SURAT TUGAS --}}
    <p style="text-align: justify;">
        Dengan hormat,<br>
        Dalam rangka maintenance perangkat PT. Global Media Inti Semesta di IDC Duren 3 maka dengan ini kami menugaskan kepada :
    </p>

    <p style="margin-left: 50px;">
        <span style="display: inline-block; width: 80px;">Nama</span>: <b>{{ $namaPics ?? 'Nama PIC Belum Ditentukan' }}</b><br>
        <span style="display: inline-block; width: 80px;">Jabatan</span>: Engineer
    </p>
    

    <br>

    <p style="text-align: justify; margin-top: -25px">
        Untuk melakukan pengerjaan yang semestinya dilakukan pada perangkat kami pada hari
        <b>{{ $tanggalKunjungan ?? 'Tanggal Kunjungan Belum Ditentukan' }}</b> di Rack <b>{{ $rack ?? 'Rack Belum Ditentukan' }}</b>.
    </p>

    <br>

    <p style="text-align: justify; margin-top: -35px;">
        Demikian surat tugas ini, atas perhatian dan kerja samanya kami ucapkan terima kasih.
    </p>
    

    {{-- SIGNATURE KANAN --}}
    <div class="signature">
        <div class="sig-title">Hormat kami,</div>

        <img src="{{ public_path('images/gmis-bravo.png') }}" class="sig-image">

        <div class="sig-name">Bravo Drajat Niti Totowibowo</div>
        <div class="sig-role">Direktur</div>
    </div>

    {{-- FOOTER --}}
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
    </div>

</body>
</html>