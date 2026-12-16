<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice Pembelian</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        @page {
            margin: 0;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            line-height: 1.5;
            padding: 20px 35px 60px 35px;
            margin: 0;
            color: #000;
        }

        .watermark {
            position: fixed;
            top: 55%; left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.75;
            z-index: -1;
        }
        .watermark img { width: 450px; }

        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .company-name { font-size: 22px; font-weight: bold; opacity: 0.55; }
        .company-desc { font-size: 16px; margin-top: -4px; opacity: 0.55; }

        hr { border: 0; border-top: 1.5px solid #000; margin: 8px 0 14px 0; }

        .invoice-title { font-size: 18px; font-weight: bold; margin-bottom: 10px; }

        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 11px; }
        .meta-table th, .meta-table td {
            border: 1px solid #000;
            padding: 6px 7px;
            text-align: center;
            vertical-align: middle;
        }
        .meta-table thead th { background-color: #bfbfbf; font-weight: bold; }

        .recipient { margin-bottom: 10px; font-size: 11px; line-height: 1.7; }

        .items-table { width: 100%; border-collapse: collapse; font-size: 11px; }
        .items-table th, .items-table td {
            border: 1px solid #000;
            padding: 5px 7px;
            vertical-align: middle;
        }
        .items-table thead th {
            background-color: #E7E6E6;
            font-weight: bold;
            text-align: center;
        }
        .items-table tbody td.center { text-align: center; }
        .items-table tbody td.right  { text-align: right; }
        .items-table tfoot td { border: 1px solid #000; padding: 5px 7px; }
        .items-table tfoot td.label {
            text-align: right;
            font-weight: bold;
            background: #E7E6E6;
        }
        .items-table tfoot td.value { text-align: right; background: #E7E6E6; }
        .items-table tfoot td.empty { border: none; background: transparent; }

        .bank-section { margin-top: 10px; font-size: 11px; line-height: 1.7; }
        .bank-section table { width: auto; border-collapse: collapse; }
        .bank-section table td { padding: 0 6px 0 0; vertical-align: top; border: none; }
        .bank-section .note { margin-top: 4px; font-size: 10.5px; font-style: italic; }

        .thanks { margin-top: 10px; font-size: 11px; }

        .bottom-container { margin-top: 20px; page-break-inside: avoid; }
        .signature-right {
            float: right;
            text-align: center;
            font-size: 11px;
            line-height: 1.6;
            width: 200px;
        }
        .sig-role {
            margin-top: -80px;
            margin-bottom: 35px;
        }
        .sig-city {
            margin-top: -13px;
        }
        .sig-img-wrap img { width: 200px; margin-top: 15px; }

        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            margin: 0;
            width: 100%;
        }
        .footer img { width: 100%; display: block; }
    </style>
</head>
<body>

    <div class="watermark">
        <img src="{{ public_path('images/watermark.jpg') }}">
    </div>

    <table class="header-table">
        <tr>
            <td width="85">
                <img src="{{ public_path('images/cut-logo.png') }}" width="75">
            </td>
            <td>
                <div class="company-name">PT. GLOBAL MEDIA DATA PRIMA</div>
                <div class="company-desc">Internet Service Provider</div>
            </td>
        </tr>
    </table>

    <hr>

    <div class="invoice-title">INVOICE</div>

@php
    $tanggal        = \Carbon\Carbon::parse($invoice->tanggal_pembelian);
    $tanggalCetak   = $tanggal->translatedFormat('d F Y');
    $tanggalTempo   = \Carbon\Carbon::parse($invoice->tempo_pembelian)->translatedFormat('d F Y');
    $nomorInvoice   = (141 + $invoice->id) . '/GMDP/' . $tanggal->format('ym');

    $subtotalBersih = 0;
    foreach ($rawItems as $row) {
        $qty   = (float) ($row['jumlah_pembelian'] ?? 0);
        $harga = (float) str_replace('.', '', (string) ($row['satuan_pembelian'] ?? 0));
        $subtotalBersih += $qty * $harga;
    }

    $pakaiPpn   = (string) ($invoice->pakai_ppn ?? '0') === '1';
    $ppnNominal = $pakaiPpn ? round($subtotalBersih * 0.11) : 0;
    $grandTotal = $subtotalBersih + $ppnNominal;
@endphp

    <table class="meta-table">
        <thead>
            <tr>
                <th style="width:20%">Nomer / Number</th>
                <th style="width:20%">Tanggal Cetak Tagihan / Statement Date</th>
                <th style="width:20%">Tanggal Jatuh Tempo / Due Date</th>
                <th style="width:20%">Total Tagihan /<br>Total Amount</th>
                <th style="width:20%">NPWP</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $nomorInvoice }}</td>
                <td>{{ $tanggalCetak }}</td>
                <td>{{ $tanggalTempo }}</td>
                <td>{{ number_format($grandTotal, 0, ',', '.') }}</td>
                <td>{{ $invoice->npwp_pelanggan ?? '-' }}</td>
            </tr>
        </tbody>
    </table>

    <div class="recipient">
        <div>Kepada / To.</div>
        <div>{{ $invoice->nama_pelanggan }}</div>
        <div>{{ $invoice->alamat_pelanggan }}</div>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width:5%">No</th>
                <th style="text-align:center; width:20%">Keterangan / Description</th>
                <th style="width:10%">Unit</th>
                <th style="width:8%">Jumlah</th>
                <th style="width:16%">Harga Satuan</th>
                <th style="width:16%">Total (Rupiah)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rawItems as $i => $row)
                @php
                    $qty    = (float) ($row['jumlah_pembelian'] ?? 0);
                    $harga  = (float) ($row['satuan_pembelian'] ?? 0);
                    $subtot = $qty * $harga;
                @endphp
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td class="center">{{ $row['item_pembelian'] ?? '-' }}</td>
                    <td class="center">{{ $row['unit_pembelian'] ?? '-' }}</td>
                    <td class="center">{{ number_format($qty, 0, ',', '.') }}</td>
                    <td class="center">{{ number_format($harga, 0, ',', '.') }}</td>
                    <td class="right">{{ number_format($subtot, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td class="empty" colspan="4"></td>
                <td class="label" style="text-align:left">Total</td>
                <td class="value">{{ number_format($subtotalBersih, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="empty" colspan="4"></td>
                <td class="label" style="text-align:left">PPN</td>
                <td class="value">{{ number_format($ppnNominal, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="empty" colspan="4"></td>
                <td class="label" style="text-align:left">Total Tagihan</td>
                <td class="value"><strong>{{ number_format($grandTotal, 0, ',', '.') }}</strong></td>
            </tr>
        </tfoot>
    </table>

    <div style="page-break-inside: avoid;">
        <div class="bank-section">
            <p>Transfer Pembayaran dapat dilakukan melalui Bank :</p>
            <table>
                @if($pakaiPpn)
                <tr>
                    <td><strong>Bank</strong></td>
                    <td><strong>: Bank Central Asia</strong></td>
                </tr>
                <tr>
                    <td><strong>Cabang</strong></td>
                    <td><strong>: Surakarta</strong></td>
                </tr>
                <tr>
                    <td><strong>Acc. No.</strong></td>
                    <td><strong>: 785.0836.161 (Rupiah)</strong></td>
                </tr>
                <tr>
                    <td><strong>Name.</strong></td>
                    <td><strong>: PT Global Media Data Prima</strong></td>
                </tr>
                @else
                <tr>
                    <td><strong>Bank</strong></td>
                    <td><strong>: Bank Central Asia</strong></td>
                </tr>
                <tr>
                    <td><strong>Acc. No.</strong></td>
                    <td><strong>: 743.500.6400</strong></td>
                </tr>
                <tr>
                    <td><strong>Name.</strong></td>
                    <td><strong>: Bravo Drajat Niti Toto Wibowo</strong></td>
                </tr>
                @endif
            </table>
            <p class="note">Mohon Mencantumkan ID Pelanggan saat melakukan pembayaran via Bank atau mengirimkan bukti pembayaran.</p>
        </div>

        <div class="thanks">Terimakasih atas kerjasamanya.</div>

        <div class="bottom-container">
            <div class="signature-right">
                <div class="sig-city">Sukoharjo, {{ $tanggal->translatedFormat('d F Y') }}</div>
                <div class="sig-label">Tanda Tangan / Signature</div>
                <div class="sig-img-wrap">
                    <img src="{{ public_path('images/ttd-lia.png') }}">
                </div>
                <div class="sig-name">&nbsp;</div>
                <div class="sig-role">(Finance)</div>
            </div>
        </div>
    </div>

    <div class="footer">
        <img src="{{ public_path('images/footer.jpg') }}" alt="Footer">
    </div>

</body>
</html>