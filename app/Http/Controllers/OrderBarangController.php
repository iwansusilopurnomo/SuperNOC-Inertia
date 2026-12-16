<?php

namespace App\Http\Controllers;

use App\Models\OrderBarang;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OrderBarangController extends Controller
{
    /**
     * Tampilkan formulir permintaan order barang (Web / Mobile Friendly).
     */
    public function showForm()
    {
        return view('order-barang.form');
    }

    /**
     * Simpan data order barang dan arahkan langsung ke halaman Preview PDF resmi.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_pembuat' => 'required|string|max:255',
            'departemen'   => 'required|string|in:Teknisi,NOC,Admin',
            'lokasi'       => 'required|string|in:Tangerang,Kebumen,Karanganyar/Palur',
            'tanggal'      => 'nullable|date',
            'nomor_surat'  => 'nullable|string|max:100',
            'catatan'      => 'nullable|string|max:1000',
            'tanda_tangan' => 'required|string',
            'items'        => 'required|array|min:1',
            'items.*.nama_barang'  => 'required|string|max:255',
            'items.*.jumlah'       => 'required|numeric|min:0.01',
            'items.*.satuan'       => 'required|string|max:50',
            'items.*.harga_satuan' => 'required|numeric|min:0',
            'items.*.keterangan'   => 'nullable|string|max:255',
        ], [
            'nama_pembuat.required' => 'Nama pembuat / penanggung jawab wajib diisi.',
            'departemen.required'   => 'Departemen wajib dipilih.',
            'lokasi.required'       => 'Lokasi wajib dipilih.',
            'tanda_tangan.required' => 'Tanda tangan manual digital wajib dibubuhkan.',
            'items.required'        => 'Minimal harus ada 1 item barang yang dipesan.',
        ]);

        $grandTotal = 0;
        $processedItems = [];

        foreach ($validated['items'] as $item) {
            $qty = (float) ($item['jumlah'] ?? 0);
            $price = (float) ($item['harga_satuan'] ?? 0);
            $total = $qty * $price;
            $grandTotal += $total;

            $processedItems[] = [
                'nama_barang'  => trim($item['nama_barang']),
                'jumlah'       => $qty,
                'satuan'       => trim($item['satuan']),
                'harga_satuan' => $price,
                'total'        => $total,
                'keterangan'   => trim($item['keterangan'] ?? ''),
            ];
        }

        $tanggal = ! empty($validated['tanggal']) ? Carbon::parse($validated['tanggal']) : Carbon::now();

        $nomorSurat = $validated['nomor_surat'] ?? null;
        if (empty($nomorSurat)) {
            $seq = (OrderBarang::max('id') ?? 0) + 1;
            $nomorSurat = sprintf('%03d/PB-GMDP/%s/%d', $seq, $tanggal->format('m'), $tanggal->year);
        }

        $order = OrderBarang::create([
            'nomor_surat'  => $nomorSurat,
            'tanggal'      => $tanggal,
            'nama_pembuat' => $validated['nama_pembuat'],
            'departemen'   => $validated['departemen'],
            'lokasi'       => $validated['lokasi'],
            'items'        => $processedItems,
            'grand_total'  => $grandTotal,
            'catatan'      => $validated['catatan'] ?? null,
            'tanda_tangan' => $validated['tanda_tangan'],
        ]);

        // Inisialisasi daftar approver sesuai Departemen & Lokasi, lalu kirimkan notifikasi WA
        $order->initializeApprovals();
        $order->sendApprovalWhatsAppNotifications();

        // Setelah form disubmit, langsung arahkan ke halaman Preview PDF resmi / status approval
        return redirect()->route('order-barang.preview', $order)
            ->with('success', 'Formulir berhasil diajukan! Permintaan approval telah dikirimkan ke WhatsApp PIC berwenang.');
    }

    /**
     * Tampilkan halaman preview PDF interaktif lengkap dengan tombol download dan print.
     */
    public function previewPdf(OrderBarang $record)
    {
        return view('order-barang.preview', compact('record'));
    }

    /**
     * Generate dan stream dokumen PDF resmi Form Permintaan Barang (Hanya jika telah disetujui penuh).
     */
    public function streamPdf(Request $request, OrderBarang $record)
    {
        if (! $record->isFullyApproved()) {
            return redirect()->route('order-barang.preview', $record)
                ->with('warning', 'Dokumen PDF resmi belum dapat digenerate karena masih menunggu persetujuan lengkap dari PIC berwenang.');
        }

        $fileName = $this->generateFileName($record);

        if (ob_get_length()) {
            ob_end_clean();
        }

        $pdf = Pdf::loadView('pdf.order-barang', [
            'record' => $record,
        ])->setPaper('a4', 'landscape');

        if ($request->boolean('download')) {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }

    /**
     * Unduh file PDF secara langsung (Hanya jika telah disetujui penuh).
     */
    public function downloadPdf(OrderBarang $record)
    {
        if (! $record->isFullyApproved()) {
            return redirect()->route('order-barang.preview', $record)
                ->with('warning', 'Dokumen PDF belum dapat diunduh karena masih menunggu persetujuan lengkap dari PIC berwenang.');
        }

        $fileName = $this->generateFileName($record);

        if (ob_get_length()) {
            ob_end_clean();
        }

        return Pdf::loadView('pdf.order-barang', [
            'record' => $record,
        ])
        ->setPaper('a4', 'landscape')
        ->download($fileName);
    }

    /**
     * Kirim ulang pesan approval WhatsApp ke nomor PIC yang belum approve.
     */
    public function resendWhatsApp(OrderBarang $record)
    {
        $record->sendApprovalWhatsAppNotifications();

        return redirect()->back()->with('success', 'Pesan approval WhatsApp berhasil dikirim ulang ke nomor PIC.');
    }

    /**
     * Buat nama file PDF yang bersih dan rapi.
     */
    protected function generateFileName(OrderBarang $record): string
    {
        $tanggal = $record->tanggal ? Carbon::parse($record->tanggal) : Carbon::now();
        $bulan = str_pad((string) $tanggal->month, 2, '0', STR_PAD_LEFT);
        $year = $tanggal->year;

        $sanitize = function ($s) {
            $s = trim((string) $s);
            $s = preg_replace('/[\/\\:\?%\*\"\<\>\|]/', '-', $s);
            $s = preg_replace('/\s+/', ' ', $s);
            return $s;
        };

        $namaPembuat = $sanitize($record->nama_pembuat ?: 'User');

        return sprintf('%s_Permintaan_Barang_%s_%d_%d.pdf', $bulan, $namaPembuat, $record->id, $year);
    }
}
