<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form Perubahan Data Pelanggan - GMDP</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            line-height: 1.2;
            margin: 6px 8px;
        }

        .header-table {
            margin-top: -40px;
        }
        .header-table td {
            vertical-align: middle;
        }

        .company-name {
            font-size: 22px;
            font-weight: bold;
            opacity: 0.50;
        }

        .company-desc {
            font-size: 18px;
            margin-top: -5px;
            opacity: 0.50;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .form-table {
            margin-top: 10px;
            margin-bottom: 10px;
        }
        .form-table th {
            text-align: left;
            padding: 3px;
            font-size: 10px;
            border-bottom: 1px solid #000;
        }
        .form-table td {
            padding: 3px 3px 3px 10px;
            vertical-align: top;
            overflow-wrap: break-word;
            word-break: break-word;
            hyphens: auto;
        }
        .form-table td:not(.label):not(.colon) {
            white-space: normal;
        }
        .form-table .label {
            width: auto;
            white-space: nowrap;
        }
        .form-table .colon {
            width: 5px;
            padding-left: 2px;
            padding-right: 2px;
        }
        .form-table tr.after-efektif td {
            padding-bottom: 18px;
        }

        .signature-table {
            margin-top: 10px;
            text-align: center;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            vertical-align: top;
            padding: 5px;
            min-height: 80px;
        }

        .materai-box {
            display: inline-block;
            border: 1px solid #000;
            padding: 10px 5px;
            font-size: 9px;
            color: #555;
            margin: 10px 0;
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

        .footer {
            position: fixed;
            bottom: -42px;
            left: 0;
            width: 100%;
            text-align: center;
            page-break-inside: avoid;
        }

        .footer img {
            width: 100%;
        }

        hr {
            border: 0;
            border-top: 2px solid #000;
            margin: 10px 0 15px 0;
        }
    </style>
</head>
<body>

    {{-- Watermark --}}
    <div class="watermark">
        <img src="{{ public_path('images/watermark.jpg') }}">
    </div>

    {{-- Header --}}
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

    {{-- Judul --}}
    <div style="text-align: center; margin-bottom: 15px;">
        <h3 style="margin: 0; font-size: 14px; text-decoration: underline;">FORM PERUBAHAN DATA PELANGGAN</h3>
        <p style="margin: 3px 0 0 0;">No: {{ $nomorForm ?? '077/FPDP-GMDP/V/2026' }}</p>
    </div>

    <p style="text-align: justify; margin-bottom: 10px;">
        Bahwa Pelanggan dan PT Global Media Data Prima dengan ini sepakat dan setuju untuk mengadakan perubahan data sebagai berikut:
    </p>
    <?php $cleanNamaPelanggan = isset($namaPelanggan) ? preg_replace('/^'.preg_quote(($idPelanggan ?? ''), '/').'\\s*/', '', $namaPelanggan) : null; ?>
    <?php $cleanNamaPelangganBaru = isset($namaPelangganBaru) ? preg_replace('/^'.preg_quote(($idPelangganBaru ?? ''), '/').'\\s*/', '', $namaPelangganBaru) : null; ?>
    <?php function rupiah($v){ if(!isset($v) || $v==='' || $v===null) return 'Rp.,-'; $n = preg_replace('/[^0-9]/','', $v); if($n==='') return 'Rp.,-'; return 'Rp. '.number_format((int)$n,0,',','.'); } ?>
    <?php function formatMbps($v){ $n = preg_replace('/[^0-9]/','', $v); if($n === '' || $n === null) return '-'; return number_format((int)$n,0,',','.') . ' Mbps'; } ?>

    {{-- Tabel Data Sebelumnya & Data Baru (Kiri-Kanan) --}}
    <table class="form-table" style="border: 1px solid #000;">
        <tr>
            <th colspan="3" style="border: 1px solid #000; text-align: center; padding: 5px;">INFORMASI DATA SEBELUMNYA</th>
            <th colspan="3" style="border: 1px solid #000; text-align: center; padding: 5px;">INFORMASI DATA BARU</th>
        </tr>
        <tr>
            <td class="label">ID Pelanggan</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{{ $idPelanggan ?? 'SUB481' }}</td>
            <td class="label">ID Pelanggan</td>
            <td class="colon">:</td>
            <td>{{ $idPelangganBaru ?? ($idPelanggan ?? '-') }}</td>
        </tr>
        <tr>
            <td class="label">Nama Pelanggan</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{{ $cleanNamaPelanggan ?? $namaPelanggan ?? 'Laju Network' }}</td>
            <td class="label">Nama Pelanggan</td>
            <td class="colon">:</td>
            <td>{{ $cleanNamaPelangganBaru ?? $cleanNamaPelanggan ?? $namaPelangganBaru ?? $namaPelanggan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">NPWP</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{{ $npwpLama ?? '-' }}</td>
            <td class="label">NPWP</td>
            <td class="colon">:</td>
            <td>{{ $npwpBaru ?? $npwpLama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Alamat Pelanggan</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{{ $alamatPelanggan ?? 'Desa Siguci RT 01 RW 02 Kecamatan Pecalungan Kabupaten Batang Provinsi Jawa Tengah' }}</td>
            <td class="label">Alamat Pelanggan</td>
            <td class="colon">:</td>
            <td>{{ $alamatPelangganBaru ?? $alamatPelanggan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Alamat Installasi</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{{ $alamatInstalasi ?? '-' }}</td>
            <td class="label">Alamat Installasi</td>
            <td class="colon">:</td>
            <td>{{ $alamatInstalasiBaru ?? $alamatInstalasi ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">PIC terkait</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{{ $pic ?? 'Sigit Prayitno Aji' }}</td>
            <td class="label">PIC terkait</td>
            <td class="colon">:</td>
            <td>{{ $picBaru ?? $pic ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Jabatan</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{{ $jabatan ?? 'Pemilik' }}</td>
            <td class="label">Jabatan</td>
            <td class="colon">:</td>
            <td>{{ $jabatanBaru ?? $jabatan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Telp Kantor / Ext</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{{ $telpKantor ?? '-' }} / {{ $ext ?? '-' }}</td>
            <td class="label">Telp Kantor / Ext</td>
            <td class="colon">:</td>
            <td>{{ ($telpKantorBaru ?? $telpKantor ?? '-') }} / {{ ($extBaru ?? $ext ?? '-') }}</td>
        </tr>
        <tr>
            <td class="label">Handphone</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{{ $handphone ?? '0852 2991 9268' }}</td>
            <td class="label">Handphone</td>
            <td class="colon">:</td>
            <td>{{ $handphoneBaru ?? $handphone ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Email</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{{ $email ?? '-' }}</td>
            <td class="label">Email</td>
            <td class="colon">:</td>
            <td>{{ $emailBaru ?? $email ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Jenis Layanan</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{!! $layananLama ?: 'MIX' !!}</td>
            <td class="label">Jenis Layanan</td>
            <td class="colon">:</td>
            <td>{!! $layananBaru ?: $layananLama ?: '-' !!}</td>
        </tr>
        <tr>
            <td class="label">Media</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{{ $mediaLama ?: 'FO' }}</td>
            <td class="label">Media</td>
            <td class="colon">:</td>
            <td>{!! $mediaBaru ?: $mediaLama ?: '-' !!}</td>
        </tr>
        <tr>
            <td class="label">Kecepatan</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{!! $kecepatanLama ?: '-' !!}</td>
            <td class="label">Kecepatan</td>
            <td class="colon">:</td>
            <td>{!! $kecepatanBaru ?: $kecepatanLama ?: '-' !!}</td>
        </tr>
        <tr>
            <td class="label">Biaya Installasi</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{!! $biayaInstalasiLama ?: '-' !!}</td>
            <td class="label">Biaya Installasi</td>
            <td class="colon">:</td>
            <td>{!! $biayaInstalasiBaru ?: $biayaInstalasiLama ?: '-' !!}</td>
        </tr>
        <tr>
            <td class="label">Biaya Bulanan</td>
            <td class="colon">:</td>
            <td style="border-right: 1px solid #000;">{!! $biayaBulananLama ?: '-' !!}</td>
            <td class="label">Biaya Bulanan</td>
            <td class="colon">:</td>
            <td>{!! $biayaBulananBaru ?: $biayaBulananLama ?: '-' !!}</td>
        </tr>
        <tr>
            <td colspan="3" style="border-right: 1px solid #000; padding: 3px 5px;"></td>
            <td class="label">Catatan Lain</td>
            <td class="colon">:</td>
            <td>{{ $catatanLain ?? '-' }}</td>
        </tr>
        <tr class="after-efektif">
            <td colspan="3" style="border-right: 1px solid #000; padding: 3px 5px;"></td>
            <td class="label">Tanggal efektif</td>
            <td class="colon">:</td>
            <td>{{ $tanggalEfektif ?? '-' }}</td>
        </tr>
    </table>

    {{-- Ketentuan --}}
    <div style="margin-top: 15px; margin-bottom: 10px;">
        <strong>Ketentuan-ketentuan lain:</strong>
        <ol style="margin-top: 10px; margin-bottom: 10px; padding-left: 28px; padding-right: 8px; text-align: justify; line-height: 1.4;">
            <li>Dengan menandatangani Form Perubahan Data Pelanggan ini, kami menyatakan bahwa seluruh data yang diberikan disini adalah benar dan kami sepakat untuk mematuhi ketentuan-ketentuan dan syarat-syarat berlangganan PT Global Media Data Prima berikut lampiran-lampirannya yang merupakan satu kesatuan dengan Form Perubahan Data Pelanggan ini.</li>
            <li>Tidak bisa downgrade layanan sebelum 12 bulan dari di tanda tanganinya Perubahan Data Pelanggan ini.</li>
            <li>Tagihan biaya bulanan pelanggan akan dihitung secara prorata oleh PT Global Media Data Prima sejak Tanggal Efektif.</li>
        </ol>
    </div>

    {{-- Tanda Tangan --}}
    <table style="width:100%; border-collapse:collapse; margin-top:10px;">
    <tr>
        <td style="width:45%; text-align:center; vertical-align:top; padding:5px;">
            <b>PT. GLOBAL MEDIA DATA PRIMA</b>
        </td>
        <td style="width:10%;"></td>
        <td style="width:45%; text-align:center; vertical-align:top; padding:5px;">
                <b>{{ strtoupper($cleanNamaPelangganBaru ?? $cleanNamaPelanggan ?? ($namaPelangganBaru ?? $namaPelanggan ?? 'PELANGGAN')) }}</b>
        </td>
    </tr>
    <tr>
        <td style="width:45%; text-align:center; vertical-align:middle; height:80px; padding:5px;">
        </td>
        <td style="width:10%;"></td>
        <td style="width:45%; text-align:center; vertical-align:middle; height:80px; padding:5px;">
    <i>Materai 10.000</i>
</td>
    </tr>
    <tr>
        <td style="width:45%; text-align:center; vertical-align:top; padding:5px;">
            <b>Bravo Drajat Niti Totowibowo</b><br>Direktur Utama
        </td>
        <td style="width:10%;"></td>
        <td style="width:45%; text-align:center; vertical-align:top; padding:5px;">
            <b>{{ $picBaru ?? $pic ?? '-' }}</b><br>{{ $jabatanBaru ?? $jabatan ?? '-' }}
        </td>
    </tr>
</table>

    {{-- Footer --}}
    <div class="footer">
        <img src="{{ public_path('images/footer.jpg') }}" alt="Footer">
    </div>

</body>
</html>