<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form Permintaan Barang &bull; {{ $record->nama_pembuat }}</title>
    <style>
        @page {
            margin: 30px 60px 30px 60px;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            line-height: 1.35;
            font-size: 10.5pt;
            background: #fff;
            margin: 0;
            padding: 0;
        }

        .header-title {
            text-align: center;
            margin-bottom: 20px;
        }

        .header-title h1 {
            font-size: 16pt;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .header-title h2 {
            font-size: 14pt;
            font-weight: bold;
            margin: 4px 0 0 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .meta-container {
            width: 100%;
            margin-bottom: 6px;
        }

        .meta-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .meta-table td {
            font-size: 10pt;
            font-weight: bold;
            vertical-align: bottom;
            padding: 0;
        }

        .meta-left {
            text-align: left;
        }

        .meta-right {
            text-align: right;
        }

        /* Order Table */
        .order-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 9.5pt;
        }

        .order-table th,
        .order-table td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: middle;
            word-wrap: break-word;
            overflow: hidden;
        }

        .order-table thead th {
            background-color: #d9e1f2;
            font-weight: bold;
            text-align: center;
            font-size: 9.5pt;
        }

        .text-center {
            text-align: center;
        }

        .text-left {
            text-align: left;
        }

        .text-right {
            text-align: right;
        }

        /* Yellow Total Row */
        .total-row td {
            background-color: #ffff00 !important;
            font-weight: bold;
            font-size: 10.5pt;
        }

        .total-row .label-total {
            text-align: right;
            padding-right: 12px;
        }

        .total-row .value-total {
            text-align: right;
        }

        /* Signature Section */
        .signature-wrapper {
            width: 100%;
            margin-top: 35px;
            page-break-inside: avoid;
        }

        .signature-box {
            float: right;
            width: 250px;
            text-align: center;
        }

        .signature-box .role-title {
            font-size: 11pt;
            margin-bottom: 8px;
            font-weight: normal;
        }

        .signature-box .signature-img-wrap {
            height: 75px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 8px;
        }

        .signature-box .signature-img {
            max-height: 75px;
            max-width: 190px;
            display: block;
            margin: 0 auto;
        }

        .signature-box .signer-name {
            font-size: 11pt;
            font-weight: normal;
            white-space: nowrap;
        }

        .clearfix::after {
            content: "";
            clear: both;
            display: table;
        }

        .catatan-box {
            margin-top: 15px;
            font-size: 9.5pt;
            color: #333;
            font-style: italic;
        }
    </style>
</head>
<body>

    <!-- Header Document -->
    <div class="header-title">
        <h1>FORM PERMINTAAN BARANG</h1>
        <h2>PT. GLOBAL MEDIA DATA PRIMA</h2>
    </div>

    <!-- Metadata: Tanggal (Kanan Sesuai Format Asli) -->
    <div class="meta-container">
        <table class="meta-table">
            <tr>
                <td class="meta-left"></td>
                <td class="meta-right">
                    Tanggal: {{ $record->formatted_tanggal }}
                </td>
            </tr>
        </table>
    </div>

    <!-- Items Table -->
    <table class="order-table">
        <thead>
            <tr>
                <th style="width: 5%;">No.</th>
                <th style="width: 30%;">Nama / Jenis Barang</th>
                <th style="width: 11%;">Jumlah Barang</th>
                <th style="width: 9%;">Satuan</th>
                <th style="width: 15%;">Harga Satuan</th>
                <th style="width: 15%;">Total</th>
                <th style="width: 15%;">Keterangan / Pekerjaan Project</th>
            </tr>
        </thead>
        <tbody>
            @php
                $items = is_array($record->items) ? $record->items : [];
                $rowCount = count($items);
            @endphp

            @forelse($items as $index => $item)
                @php
                    $qty = (float) ($item['jumlah'] ?? 0);
                    $price = (float) ($item['harga_satuan'] ?? 0);
                    $subtotal = isset($item['total']) && $item['total'] !== '' ? (float) $item['total'] : ($qty * $price);
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-left">{{ $item['nama_barang'] ?? '-' }}</td>
                    <td class="text-center">{{ $qty > 0 ? (intval($qty) == $qty ? intval($qty) : $qty) : '-' }}</td>
                    <td class="text-center">{{ $item['satuan'] ?? '-' }}</td>
                    <td class="text-right">
                        @if($price > 0)
                            Rp {{ number_format($price, 0, ',', '.') }}
                        @else
                            Rp -
                        @endif
                    </td>
                    <td class="text-right">
                        @if($subtotal > 0)
                            Rp {{ number_format($subtotal, 0, ',', '.') }}
                        @else
                            Rp -
                        @endif
                    </td>
                    <td class="text-left">{{ $item['keterangan'] ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td class="text-center">1</td>
                    <td class="text-left">-</td>
                    <td class="text-center">-</td>
                    <td class="text-center">-</td>
                    <td class="text-right">Rp -</td>
                    <td class="text-right">Rp -</td>
                    <td class="text-left">-</td>
                </tr>
            @endforelse

            {{-- Optional padding row if only 1 item, matching the visual appearance of Excel format in sample --}}
            @if($rowCount === 1)
                <tr>
                    <td class="text-center">&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td class="text-right">Rp &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-</td>
                    <td>&nbsp;</td>
                </tr>
            @endif

            <!-- Summary Total Row (Kuning Sesuai Contoh) -->
            <tr class="total-row">
                <td colspan="5" class="label-total">Total</td>
                <td class="value-total">
                    Rp {{ number_format($record->grand_total, 0, ',', '.') }}
                </td>
                <td>&nbsp;</td>
            </tr>
        </tbody>
    </table>

    @if($record->catatan)
        <div class="catatan-box">
            <strong>Catatan:</strong> {{ $record->catatan }}
        </div>
    @endif

    <!-- Signature Block (Pembuat / Penanggung Jawab) -->
    <div style="width: 100%; margin-top: 25px; page-break-inside: avoid;">
        <table style="width: 100%; table-layout: fixed; border: none; border-collapse: collapse;">
            <tr>
                <td style="width: 70%; border: none;"></td>
                <td style="width: 30%; border: none; text-align: center; vertical-align: top;">
                    <div style="font-size: 11pt; margin-bottom: 8px; text-align: center;">
                        Pembuat / Penanggung Jawab
                    </div>
                    <div style="height: 75px; text-align: center; line-height: 75px;">
                        @php
                            $ttd = $record->cropped_tanda_tangan ?: $record->tanda_tangan;
                        @endphp
                        @if($ttd)
                            <img src="{{ $ttd }}" style="max-height: 75px; max-width: 180px; vertical-align: middle; display: inline-block; margin: 0 auto;" alt="TTD">
                        @else
                            <div style="height: 65px;"></div>
                        @endif
                    </div>
                    <div style="font-size: 11pt; margin-top: 8px; text-align: center; white-space: nowrap;">
                        ( {{ $record->nama_pembuat ?: '                    ' }} )
                    </div>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>

