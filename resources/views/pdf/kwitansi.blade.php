<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi - {{ $kwitansi->nomor_kwitansi ?: $kwitansi->display_nomor }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        @page {
            margin: 0;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #111111;
            line-height: 1.35;
            background-color: #ffffff;
            margin: 0;
            padding: 8pt 15mm 0 15mm;
        }

        .receipt-card {
            border: 1.5px solid #000000;
            padding: 12px 16px;
            page-break-inside: avoid;
        }

        /* HEADER */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }

        .header-left {
            width: 48%;
            vertical-align: top;
            text-align: left;
        }

        .kwitansi-title {
            font-family: DejaVu Serif, serif;
            font-size: 20px;
            font-weight: bold;
            color: #00508c;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .receipt-number {
            font-size: 11px;
            font-weight: bold;
            color: #000000;
        }

        .no-label {
            margin-right: 4px;
        }

        .no-value {
            color: #000000;
            border-bottom: 1px dotted #000000;
            padding-bottom: 1px;
            letter-spacing: 0.3px;
        }

        .header-right {
            width: 52%;
            vertical-align: top;
            text-align: right;
        }

        .company-table {
            border-collapse: collapse;
            margin-left: auto;
            margin-right: 0;
        }

        .company-logo-cell {
            width: 55px;
            vertical-align: middle;
            text-align: center;
            padding-right: 8px;
        }

        .company-logo {
            width: 50px;
            height: auto;
            display: block;
        }

        .company-info-cell {
            vertical-align: middle;
            text-align: left;
            border-left: 1.5px solid #000000;
            padding-left: 8px;
        }

        .company-name {
            font-size: 10.5px;
            font-weight: bold;
            color: #00508c;
            line-height: 1.2;
            margin-bottom: 1px;
        }

        .company-building {
            font-size: 8.5px;
            font-weight: bold;
            color: #333333;
            line-height: 1.2;
        }

        .company-address {
            font-size: 7.5px;
            line-height: 1.25;
            color: #444444;
        }

        .company-email {
            color: #0066cc;
            text-decoration: underline;
        }

        .header-divider {
            width: 100%;
            height: 1px;
            background-color: #000000;
            margin: 6px 0 10px 0;
        }

        /* CONTENT FIELDS */
        .content-table {
            width: 100%;
            border-collapse: collapse;
        }

        .col-label {
            width: 130px;
            font-weight: bold;
            font-size: 10.5px;
            color: #000000;
            vertical-align: middle;
            padding: 5px 0;
        }

        .col-colon {
            width: 16px;
            text-align: center;
            font-weight: bold;
            font-size: 10.5px;
            color: #000000;
            vertical-align: middle;
            padding: 5px 0;
        }

        .col-value {
            vertical-align: middle;
            padding: 5px 0;
        }

        .field-line {
            border-bottom: 1.5px solid #000000;
            padding-bottom: 2px;
            font-size: 11px;
            color: #000000;
            min-height: 16px;
        }

        /* MID DIVIDER */
        .mid-divider {
            width: 100%;
            height: 1px;
            background-color: #000000;
            margin: 10px 0 8px 0;
        }

        /* BOTTOM ROW */
        .bottom-table {
            width: 100%;
            border-collapse: collapse;
        }

        .bottom-nominal-col {
            width: 50%;
            vertical-align: middle;
        }

        .rp-label {
            font-size: 13px;
            font-weight: bold;
            color: #000000;
            display: inline-block;
            vertical-align: middle;
            margin-right: 6px;
        }

        .bottom-sig-col {
            width: 50%;
            vertical-align: middle;
            text-align: right;
            padding-right: 15px;
        }

        .signature-box {
            margin-left: auto;
            margin-right: 0;
            width: 190px;
            border-collapse: collapse;
        }

        .signature-date {
            font-size: 10px;
            text-align: center;
            padding-bottom: 2px;
            color: #111111;
            white-space: nowrap;
        }

        .signature-img-cell {
            text-align: center;
            height: 52px;
            vertical-align: middle;
        }

        .signature-img {
            height: 48px;
            max-width: 145px;
            width: auto;
            display: inline-block;
            vertical-align: middle;
        }

        .signature-space {
            height: 48px;
        }

        .signature-line {
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            color: #000000;
            padding-top: 2px;
            white-space: nowrap;
        }
    </style>
</head>
<body>

@php
    $imgTerbilang = \App\Helpers\KwitansiHelper::parallelogram($kwitansi->terbilang, 430, 24, true, false, false, 8.5);
    $imgNominal   = \App\Helpers\KwitansiHelper::parallelogram($kwitansi->formatted_nominal, 130, 24, false, false, true, 9.5);

    $tanggalCarbon = \Carbon\Carbon::parse($kwitansi->tanggal ?? now());
    $tempat = $kwitansi->tempat ?: 'Sukoharjo';
    $tanggalTeks = $tempat . ', ' . $tanggalCarbon->translatedFormat('d F Y');
@endphp

<div class="receipt-card">

    <!-- HEADER: KWITANSI PENERIMAAN (LEFT) vs LOGO & PERUSAHAAN (RIGHT) -->
    <table class="header-table" cellpadding="0" cellspacing="0">
        <tr>
            <!-- LEFT: TITLE & NOMOR -->
            <td class="header-left">
                <div class="kwitansi-title">Kwitansi Penerimaan</div>
                <div class="receipt-number">
                    <span class="no-label">No. :</span>
                    <span class="no-value">{{ $kwitansi->nomor_kwitansi ?: $kwitansi->display_nomor }}</span>
                </div>
            </td>

            <!-- RIGHT: LOGO & COMPANY INFO -->
            <td class="header-right">
                <table class="company-table" cellpadding="0" cellspacing="0" align="right">
                    <tr>
                        <td class="company-logo-cell">
                            <img src="{{ public_path('images/cut-logo.png') }}" class="company-logo" alt="Logo">
                        </td>
                        <td class="company-info-cell">
                            <div class="company-name">PT. GLOBAL MEDIA DATA PRIMA</div>
                            <div class="company-building">Kawasan Bisnis Terpadu The Park</div>
                            <div class="company-address">
                                Office Park, Jl. Ir. Soekarno Blok C No.25, Dusun II, Madegondo,<br>
                                Kec. Grogol, Kab. Sukoharjo, Jawa Tengah 57552<br>
                                Telp. (+62-271) 643029 | HP (+62) 812 8706 7753<br>
                                Email: <span class="company-email">info@pt-globalmedia.net</span>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- DIVIDER LINE -->
    <div class="header-divider"></div>

    <!-- CONTENT FIELDS -->
    <table class="content-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="col-label">Telah terima dari</td>
            <td class="col-colon">:</td>
            <td class="col-value">
                <div class="field-line">
                    {{ $kwitansi->telah_terima_dari }}
                </div>
            </td>
        </tr>
        <tr>
            <td class="col-label">Uang sejumlah</td>
            <td class="col-colon">:</td>
            <td class="col-value">
                <img src="{{ $imgTerbilang }}" style="width: 430px; height: 24px; display: inline-block; vertical-align: middle;" alt="Terbilang">
            </td>
        </tr>
        <tr>
            <td class="col-label">Untuk pembayaran</td>
            <td class="col-colon">:</td>
            <td class="col-value">
                <div class="field-line">
                    {{ $kwitansi->untuk_pembayaran }}
                </div>
            </td>
        </tr>
    </table>

    <!-- MID DIVIDER LINE -->
    <div class="mid-divider"></div>

    <!-- BOTTOM SECTION: NOMINAL (LEFT) & SIGNATURE (RIGHT) -->
    <table class="bottom-table" cellpadding="0" cellspacing="0">
        <tr>
            <!-- NOMINAL (LEFT) -->
            <td class="bottom-nominal-col">
                <span class="rp-label">Rp.</span>
                <img src="{{ $imgNominal }}" style="width: 130px; height: 24px; display: inline-block; vertical-align: middle;" alt="Nominal">
            </td>

            <!-- SIGNATURE (RIGHT) -->
            <td class="bottom-sig-col">
                <table class="signature-box" cellpadding="0" cellspacing="0" align="right">
                    <tr>
                        <td class="signature-date">
                            {{ $tanggalTeks }}
                        </td>
                    </tr>
                    <tr>
                        <td class="signature-img-cell">
                            @php
                                $ttdFile = $kwitansi->signature_image;
                            @endphp
                            @if($ttdFile && file_exists(public_path('images/' . $ttdFile)))
                                <img src="{{ public_path('images/' . $ttdFile) }}" class="signature-img" alt="TTD">
                            @else
                                <div class="signature-space"></div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="signature-line">
                            ( {{ $kwitansi->signer_name }} )
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

</div>

</body>
</html>
