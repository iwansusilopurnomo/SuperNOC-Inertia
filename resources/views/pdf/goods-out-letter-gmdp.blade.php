<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Keluar Barang {{ strtoupper($company) }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            margin: 20px 35px;
        }
        .header-table td { vertical-align: middle; }
        .company-name { font-size: 25px; font-weight: bold; opacity: 0.50; }
        .company-desc { font-size: 20px; margin-top: -10px; opacity: 0.50; }
        table { width: 100%; border-collapse: collapse; }
        .info-table td { padding: 4px 0; font-size: 12px; }
        .data-table th, .data-table td {
            border: 1px solid #000;
            padding: 10px 6px;
            font-size: 11px;
            vertical-align: middle;
        }
        .data-table th { text-align: center; background-color: #f2f2f2; }
        .bottom-container { page-break-inside: avoid; margin-top: 40px; }
        .signature { margin-top: 30px; text-align: right; line-height: 1.5; }
        .sig-title { font-size: 12px; margin-right: 60px; margin-bottom: 15px; }
        .sig-image { width: 220px; margin-right: -20px; display: inline-block; }
        .sig-name { font-weight: bold; font-size: 12px; margin-top: 10px; }
        .sig-role { margin-right: 60px; font-size: 12px; }
        .watermark {
            position: fixed; top: 55%; left: 50%;
            transform: translate(-50%, -50%); opacity: 0.75; z-index: -1;
        }
        .watermark img { width: 450px; }
        .footer { margin-top: 40px; text-align: center; margin-left: -35px; margin-right: -35px; width: calc(100% + 70px); }
        .footer img { width: 100%; }
        hr { border: 0; border-top: 1px solid #000; margin: 10px 0 20px 0; }
    </style>
</head>
<body>
    <div class="watermark">
        <img src="{{ public_path('images/watermark.jpg') }}">
    </div>

    <table class="header-table">
        <tr>
            <td width="90">
                <img src="{{ public_path('images/cut-logo.png') }}" width="80">
            </td>
            <td>
                <div class="company-name">
                    {{ $company == 'gmdp' ? 'PT. GLOBAL MEDIA DATA PRIMA' : 'PT. GLOBAL MEDIA INFO SOLUSI' }}
                </div>
                <div class="company-desc">Internet Service Provider</div>
            </td>
        </tr>
    </table>

    <hr>
    
    <p style="text-align:right; margin-bottom: 25px;">
        Tangerang, {{ now()->translatedFormat('d F Y') }}
    </p>

    <table class="info-table">
        <tr>
            <td width="50">Nomor</td>
            <td>: {{ $nomorSurat }}</td>
        </tr>
        <tr>
            <td>Perihal</td>
            <td>: Surat Keterangan Keluar Barang</td>
        </tr>
    </table>

    <br>

    <p style="text-align: justify; margin-bottom: 20px;">
        Dengan hormat,<br>
        Bersama ini, kami <b>{{ $company == 'gmdp' ? 'PT. Global Media Data Prima' : 'PT. Global Media Info Solusi' }}</b> bermaksud akan mengeluarkan perangkat pada hari 
        <b>{{ \Carbon\Carbon::parse($record->tanggal_keluar)->translatedFormat('l, d F Y') }}</b> di rack <b>{{ $record->rack }}</b> 
        dengan data-data sebagai berikut:
    </p>

    <table class="data-table">
        <thead>
            <tr>
                <th width="35">No</th>
                <th>Vendor Perangkat</th>
                <th>Tipe Perangkat</th>
                <th>Serial Number</th>
                <th width="60">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            {{-- Cek apakah mencetak bulk atau satuan --}}
            @if(isset($records))
                @foreach($records as $index => $item)
                <tr>
                    <td align="center">{{ $index + 1 }}</td>
                    <td align="center">{{ $item->vendor_perangkat }}</td>
                    <td align="center">{{ $item->tipe_perangkat }}</td>
                    <td align="center">{{ $item->sn_perangkat }}</td>
                    <td align="center">1 Unit</td>
                </tr>
                @endforeach
            @else
                <tr>
                    <td align="center">1</td>
                    <td align="center">{{ $record->vendor_perangkat }}</td>
                    <td align="center">{{ $record->tipe_perangkat }}</td>
                    <td align="center">{{ $record->sn_perangkat }}</td>
                    <td align="center">1 Unit</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="bottom-container">
        <p style="text-align: justify; margin-bottom: 55px; margin-top: -20px;">
            Demikian surat keterangan keluar barang ini kami buat sesuai dengan data yang kami miliki. 
            Atas perhatian dan kerjasamanya kami ucapkan terima kasih.
        </p>

        <div class="signature">
            <div class="sig-title">Hormat kami,</div>
            <img src="{{ public_path('images/ttd-bravo-new.png') }}" class="sig-image">
            <div class="sig-name">Bravo Drajat Niti Totowbowo</div>
            <div class="sig-role">Direktur</div>
        </div>

        <div class="footer">
            <img src="{{ public_path('images/footer.jpg') }}" alt="Footer">
        </div>
    </div>
</body>
</html>