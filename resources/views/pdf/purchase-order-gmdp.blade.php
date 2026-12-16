<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Purchase Order - {{ $displayId ?? $po->id }}</title>
    <style>
        @page {
            margin-top: 20px;
            margin-bottom: 20px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            margin: 0px 35px;
            page-break-after: always;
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

        /* INFO SECTION */
        .info-table {
            width: 100%;
            margin-top: 25px;
            margin-bottom: 15px;
        }

        .info-table td {
            vertical-align: top;
            padding: 2px 0;
        }

        /* MAIN TABLE */
        .item-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }

        .item-table th {
            border: 1px solid #000;
            padding: 8px;
            text-align: center;
        }

        .item-table td {
            border: 1px solid #000;
            padding: 10px;
            vertical-align: top;
        }

        .item-list {
            margin: 5px 0 0 15px;
            padding: 0;
            list-style-type: disc;
        }

        /* KETERANGAN */
        .keterangan-box {
            margin-top: 10px;
            margin-bottom: 5px;
            padding: 7px 10px;
            border-left: 3px solid #000;
            /* background-color: #f9f9f9; */
            font-size: 11px;
        }

        .keterangan-label {
            font-weight: bold;
            margin-bottom: 2px;
        }

        /* SIGNATURE SECTION */
        .sig-container {
            width: 100%;
            margin-top: 15px;
            margin-bottom: 5px;
        }

        .sig-table {
            width: 260px;
            margin-left: auto;
            border-collapse: collapse;
        }

        .sig-table th {
            border: 1px solid #000;
            padding: 3px 5px;
            font-weight: normal;
            width: 33.33%;
            font-size: 10px;
        }

        .sig-table td {
            border: 1px solid #000;
            height: 48px;
            text-align: center;
            vertical-align: bottom;
            padding-bottom: 2px;
        }

        .sig-image {
            width: 110px;
            display: block;
            margin: 3px auto 1px auto;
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

        /* FOOTER FULL WIDTH */
        .footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            margin-left: -35px;
            margin-right: -35px;
            width: calc(100% + 70px);
            text-align: center;
        }

        .footer img {
            width: 100%;
            display: block;
        }

        hr {
            border: 0;
            border-top: 1px solid #000;
            margin: 5px 0 10px 0;
        }
    </style>
</head>
<body>

    <div class="watermark">
        <img src="{{ public_path('images/watermark.jpg') }}">
    </div>

    {{-- HEADER --}}
    <table class="header-table">
        <tr>
            <td width="90">
                <img src="{{ public_path('images/cut-logo.png') }}" width="80">
            </td>
            <td>
                <div class="company-name">PT. GLOBAL MEDIA DATA PRIMA</div>
                <div class="company-desc">Internet Service Provider</div>
            </td>
        </tr>
    </table>

    <hr>

    <table class="info-table">
        <tr>
            <td width="15%">PO Date</td>
            <td width="40%">: {{ ($po->created_at ?? now())->format('d F Y') }}</td>
            <td width="15%">PO No.</td>
            <td width="30%">: {{ $displayId ?? $po->id }}/PO/GMDP/{{ ($po->created_at ?? now())->format('Y') }}</td>
        </tr>
        <tr>
            <td>PO To</td>
            <td colspan="3">: <b>{{ $po->nama_vendor }}</b></td>
        </tr>
        <tr>
            <td></td>
            <td colspan="3" style="padding-left: 7px;">{{ $po->alamat_vendor }}</td>
        </tr>
        <tr>
            <td>Hal</td>
            <td colspan="3">: {{ $po->jenis_po }}</td>
        </tr>
    </table>

    <p style="margin-top: 25px;">Sehubungan dengan kebutuhan {{ $po->jenis_po }} pada site PT. Global Media Data Prima, maka dengan ini kami mengajukan permohonan link yang dimaksud sebagai berikut :</p>

    {{-- ITEM TABLE --}}
    <table class="item-table">
        <thead>
            <tr>
                <th width="5%">No.</th>
                <th width="65%">Item Description</th>
                <th width="30%">Biaya</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td align="center">01.</td>
                <td>
                    @php
                        $alamatFull = $po->alamat_lastmile ?? '';
                        $koordinat = null;
                        if (preg_match('/(-?\d{1,3}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)/', $alamatFull, $m)) {
                            $koordinat = $m[1] . ',' . $m[2];
                            $alamatText = trim(str_replace($m[0], '', $alamatFull));
                            $alamatText = rtrim($alamatText, ' -');
                        } else {
                            $alamatText = trim($alamatFull);
                        }
                    @endphp
                    <b>{{ $alamatText }}
                    @if($koordinat)
                        <br>{{ $koordinat }}
                    @endif</b>
                    <ul class="item-list">
                        <li>
                            @if($po->jenis_po === 'PO Upgrade' || $po->jenis_po === 'Upgrade')
                                Upgrade dari {{ $po->kapasitas_sebelumnya }} menjadi {{ $po->kapasitas_po }}
                            @elseif($po->jenis_po === 'PO Downgrade' || $po->jenis_po === 'Downgrade')
                                Downgrade dari {{ $po->kapasitas_sebelumnya }} menjadi {{ $po->kapasitas_po }}
                            @else
                                Kapasitas {{ $po->kapasitas_po }}
                            @endif
                        </li>
                        <li>Payment: {{ $po->payment_vendor ?? $po->payment_po }}</li>
                        <?php $rfs = $po->rfs_po ?? null; ?>
                        <li>RFS: <?php echo ($rfs && $rfs !== 'ASAP') ? \Carbon\Carbon::parse($rfs)->format('d/m/Y') : 'ASAP'; ?></li>
                        <li>Kontrak {{ $po->kontrak_po }}</li>
                        @if(!empty($po->keterangan))
                        <li>Keterangan: {{ $po->keterangan }}</li>
                    @endif
                    </ul>
                </td>
                <td>
                    <table width="100%" style="border: none;">
                        <tr>
                            <td style="border:none; padding:4px 0; white-space:nowrap;">Monthly: Rp. {{ number_format(is_numeric($po->monthly_po) ? $po->monthly_po : (int) str_replace(['.',','], ['', ''], $po->monthly_po ?? '0'), 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td style="border:none; padding:4px 0; white-space:nowrap;">OTC: Rp. {{ number_format(is_numeric($po->otc_vendor ?? $po->otc_po) ? ($po->otc_vendor ?? $po->otc_po) : (int) str_replace(['.',','], ['', ''], ($po->otc_vendor ?? $po->otc_po) ?? '0'), 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- KETERANGAN --}}
    {{-- @if(!empty($po->keterangan))
    <div class="keterangan-box">
        <div class="keterangan-label">Keterangan:</div>
        <div>{{ $po->keterangan }}</div>
    </div>
    @endif --}}

    <p style="margin-bottom: -15px;">Demikian surat permohonan PO ini kami buat agar segera di tindak lanjuti.</p>
    <p>Finally Thanks for your attention and cooperation.</p>

    <div class="sig-container" style="page-break-inside: avoid;">
        <table class="sig-table">
            <tr>
                <th style="width:33%">Request By</th>
                <th style="width:33%">Checked By</th>
                <th style="width:34%">Approved By</th>
            </tr>
            <tr>
                <td>
                    <img src="{{ public_path('images/ttd-lia.png') }}" class="sig-image">
                    <div style="font-size:10px; font-weight:bold; line-height:1.2;">Lia Lestari</div>
                </td>
                <td>
                    <img src="{{ public_path('images/ttd-kukuh.png') }}" class="sig-image">
                    <div style="font-size:10px; font-weight:bold; line-height:1.2;">Kukuh SAI</div>
                </td>
                <td>
                    <img src="{{ public_path('images/ttd-bravo-new.png') }}" class="sig-image">
                    <div style="font-size:10px; font-weight:bold; line-height:1.2;">Bravo Drajat NTW</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- FOOTER --}}
    <div class="footer">
        <img src="{{ public_path('images/footer.jpg') }}" alt="Footer">
    </div>

</body>
</html>