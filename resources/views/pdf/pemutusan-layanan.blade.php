<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pemutusan Layanan - {{ $record->no_surat }}</title>
    <style>
        @page {
            margin: 10px 35px 60px 35px; 
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10pt;
            line-height: 1.3;
            color: #111111;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: middle;
        }

        .company-name {
            font-size: 22px;
            font-weight: bold;
            opacity: 0.50;
            letter-spacing: 0.5px;
        }

        .company-desc {
            font-size: 16px;
            margin-top: -3px;
            opacity: 0.60;
        }

        hr {
            border: 0;
            border-top: 2px solid #000;
            margin: 5px 0;
        }

        .info-table td {
            padding: 1px 0;
            vertical-align: top;
        }

        .details-table {
            margin: 5px 0 5px 20px;
            width: 95%;
        }

        .details-table td {
            padding: 2px 0;
            vertical-align: top;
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
        }

        .signature {
            margin-top: 15px;
            float: right;
            text-align: center;
            line-height: 1.3;
            width: 250px;
        }

        .sig-title {
            margin-bottom: 3px;
        }

        .sig-company {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .sig-image {
            width: 200px;
            margin: 0 auto;
            display: block;
        }

        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }

        .footer {
            position: fixed;
            bottom: -60px;
            left: -35px;
            right: -35px;
            width: calc(100% + 70px);
            text-align: center;
        }

        .footer img {
            width: 100%;
        }
        
        .compact-p {
            margin-bottom: 8px;
            text-align: justify;
        }
    </style>
</head>
<body>

    @php
        $raw = $record->no_surat ?? '';
        $display = $raw;
        $suffix = '';
        if (preg_match('/^(\d+)(\/.*)$/', $raw, $m)) {
            $suffix = $m[2];
        }
        $displayNum = str_pad(((int) $record->id) + 21, 3, '0', STR_PAD_LEFT);
        if ($suffix !== '') {
            $display = $displayNum . $suffix;
        } else {
            $display = $displayNum;
        }
    @endphp

    <div class="watermark">
        <img src="{{ public_path('images/watermark.jpg') }}">
    </div>

    <table class="header-table">
        <tr>
            <td width="80">
                <img src="{{ public_path('images/cut-logo.png') }}" width="70">
            </td>
            <td>
                <div class="company-name">PT. GLOBAL MEDIA DATA PRIMA</div>
                <div class="company-desc">Internet Service Provider</div>
            </td>
        </tr>
    </table>

    <hr>
    
    <p style="text-align: right; margin-bottom: 10px; margin-top: 5px;">
        {{ $record->tempat_surat }}, {{ \Carbon\Carbon::parse($record->tanggal_surat)->translatedFormat('d F Y') }}
    </p>

    <table class="info-table" style="margin-bottom: 10px;">
        <tr>
            <td width="60">Nomor</td>
            <td width="15">:</td>
            <td>{{ $display }}</td>
        </tr>
        <tr>
            <td>Perihal</td>
            <td>:</td>
            <td>{{ $record->hal }}</td>
        </tr>
    </table>

    

    <p style="margin-bottom: 10px; line-height: 1.3;">
        Kepada Yth.<br>
        {{ $record->vendorTujuan->nama_vendor }}<br>
        {!! nl2br(e($record->vendorTujuan->alamat_vendor)) !!}
    </p>

    <p class="compact-p" style="margin-bottom: 0;">Dengan hormat,</p>
    <p class="compact-p" style="margin-bottom: 5px; margin-top: 0;">Saya yang bertanda tangan di bawah ini:</p>

    <table class="details-table">
        <tr>
            <td width="130">Nama</td>
            <td width="15">:</td>
            <td>{{ $record->nama_pemohon }}</td>
        </tr>
        <tr>
            <td>Jabatan</td>
            <td>:</td>
            <td>{{ $record->jabatan_pemohon }}</td>
        </tr>
    </table>
    
    <p class="compact-p" style="margin-bottom: 5px; margin-top: 5px;">Bertindak untuk atas nama</p>
    
    <table class="details-table" style="margin-bottom: 10px;">
        <tr>
            <td width="130">Nama Perusahaan</td>
            <td width="15">:</td>
            <td>{{ $record->perusahaan_pemohon }}</td>
        </tr>
        <tr>
            <td>Alamat</td>
            <td>:</td>
            <td style="text-align: justify;">{{ $record->alamat_pemohon }}</td>
        </tr>
        <tr>
            <td>No. Telp</td>
            <td>:</td>
            <td>{{ $record->telp_pemohon }}</td>
        </tr>
    </table>

    <p class="compact-p">
        Dengan ini mengajukan permintaan berhenti berlangganan atas layanan internet {{ $record->vendorLayanan->nama_vendor }}. Adapun rincian layanan yang terpasang adalah sebagai berikut:
    </p>

    <table class="details-table">
        <tr>
            <td width="130">Layanan</td>
            <td width="15">:</td>
            <td>{{ $record->jenis_layanan }}</td>
        </tr>
        <tr>
            <td>Kecepatan</td>
            <td>:</td>
            <td>{{ $record->kecepatan }}</td>
        </tr>
        <tr>
            <td>Lokasi Pemasangan</td>
            <td>:</td>
            <td style="text-align: justify;">{{ $record->lokasi_pemasangan }}</td>
        </tr>
        @if($record->sid_pelanggan)
        <tr>
            <td>SID Pelanggan</td>
            <td>:</td>
            <td>{{ $record->sid_pelanggan }}</td>
        </tr>
        @endif
        <tr>
            <td>Terminate</td>
            <td>:</td>
            <td>{{ \Carbon\Carbon::parse($record->tanggal_terminate)->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td>Alasan</td>
            <td>:</td>
            <td>{{ $record->alasan }}</td>
        </tr>
        @if($record->note)
        <tr>
            <td>Note</td>
            <td>:</td>
            <td style="font-style: italic;">{{ $record->note }}</td>
        </tr>
        @endif
    </table>

    <p class="compact-p" style="margin-top: 10px;">
        Demikian permohonan pemutusan layanan ini kami sampaikan, mohon agar dapat diproses secepatnya. Atas perhatian dan kerjasamanya kami ucapkan terima kasih.
    </p>

    <div class="signature" style="margin-top: 5px;">
        <div class="sig-title">Hormat kami,</div>

        <img src="{{ public_path('images/ttd-bravo-new.png') }}" class="sig-image">

        <div class="sig-name">{{ $record->nama_pemohon }}</div>
        <div class="sig-role">{{ $record->jabatan_pemohon }}</div>
    </div>

    <div class="footer">
        <img src="{{ public_path('images/footer.jpg') }}" alt="Footer Perusahaan">
    </div>

</body>
</html>