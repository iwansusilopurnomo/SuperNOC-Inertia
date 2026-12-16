<?php

namespace App\Models;

use App\Services\GoWAClient;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class OrderBarang extends Model
{
    use HasFactory;

    protected $table = 'order_barangs';

    protected $fillable = [
        'nomor_surat',
        'tanggal',
        'nama_pembuat',
        'departemen',
        'lokasi',
        'items',
        'grand_total',
        'status_approval',
        'approval_data',
        'approved_at',
        'rejected_at',
        'rejection_note',
        'catatan',
        'tanda_tangan',
    ];

    protected $casts = [
        'tanggal'         => 'date',
        'items'           => 'array',
        'grand_total'     => 'integer',
        'approval_data'   => 'array',
        'approved_at'     => 'datetime',
        'rejected_at'     => 'datetime',
    ];

    /**
     * Tentukan daftar nomor WhatsApp dan role PIC yang wajib approve berdasarkan Departemen & Lokasi.
     *
     * Aturan:
     * - Teknisi Tangerang: +62 821-1242-8434 (1 PIC)
     * - Teknisi Kebumen: +62 821-1242-8434 dan +62 857-2620-1381 (2 PIC - keduanya wajib approve)
     * - Teknisi Karanganyar/Palur: +62 819-0603-6230 (1 PIC)
     * - NOC: +62 838-0634-7718 (1 PIC)
     * - Admin: +62 896-0156-6813 (1 PIC)
     */
    public static function getApproversFor(?string $departemen, ?string $lokasi = null): array
    {
        $dep = trim((string) $departemen);
        $lok = trim((string) $lokasi);
        $cfg = AppSetting::whatsappRecipients();

        $parseList = static function (string $raw, array $roles): array {
            $nums = array_values(array_filter(array_map('trim', explode(',', $raw))));
            $out = [];
            foreach ($nums as $i => $num) {
                $out[] = [
                    'nomor' => $num,
                    'role' => $roles[$i] ?? ('PIC ' . ($i + 1)),
                ];
            }

            return $out;
        };

        if (strcasecmp($dep, 'Teknisi') === 0) {
            if (strcasecmp($lok, 'Kebumen') === 0) {
                return $parseList($cfg['order_teknisi_kebumen'], ['PIC 1 Kebumen', 'PIC 2 Kebumen']);
            }

            if (strcasecmp($lok, 'Karanganyar/Palur') === 0 || str_contains(strtolower($lok), 'karanganyar') || str_contains(strtolower($lok), 'palur')) {
                return $parseList($cfg['order_teknisi_karanganyar'], ['PIC Teknisi Karanganyar/Palur']);
            }

            // Tangerang (default untuk Teknisi)
            return $parseList($cfg['order_teknisi_tangerang'], ['PIC Teknisi Tangerang']);
        }

        if (strcasecmp($dep, 'NOC') === 0) {
            return $parseList($cfg['order_noc'], ['PIC NOC']);
        }

        if (strcasecmp($dep, 'Admin') === 0) {
            return $parseList($cfg['order_admin'], ['PIC Admin']);
        }

        // Fallback default
        return $parseList($cfg['order_teknisi_tangerang'], ['PIC Approval']);
    }

    /**
     * Inisialisasi struktur approval_data apabila belum di-generate.
     */
    public function initializeApprovals(): void
    {
        $approvers = self::getApproversFor($this->departemen, $this->lokasi);
        $data = [];

        foreach ($approvers as $idx => $appr) {
            $data[] = [
                'index'       => $idx,
                'nomor'       => $appr['nomor'],
                'role'        => $appr['role'],
                'status'      => 'pending', // 'pending', 'approved', 'rejected'
                'approved_at' => null,
                'notes'       => null,
            ];
        }

        $this->approval_data = $data;
        $this->status_approval = 'pending';
        $this->save();
    }

    /**
     * Cek apakah seluruh PIC yang berwenang telah memberikan persetujuan (approve).
     */
    public function isFullyApproved(): bool
    {
        if ($this->status_approval === 'approved') {
            return true;
        }

        $approvals = $this->approval_data;
        if (empty($approvals) || ! is_array($approvals)) {
            return false;
        }

        foreach ($approvals as $item) {
            if (($item['status'] ?? 'pending') !== 'approved') {
                return false;
            }
        }

        return true;
    }

    /**
     * Cek apakah order ditolak oleh salah satu PIC.
     */
    public function isRejected(): bool
    {
        return $this->status_approval === 'rejected';
    }

    /**
     * Catat persetujuan dari PIC tertentu berdasarkan indeksnya.
     */
    public function recordApproval(int $approverIndex, ?string $notes = null): bool
    {
        $approvals = $this->approval_data ?? [];

        if (! isset($approvals[$approverIndex])) {
            return false;
        }

        $approvals[$approverIndex]['status'] = 'approved';
        $approvals[$approverIndex]['approved_at'] = Carbon::now()->toDateTimeString();
        $approvals[$approverIndex]['notes'] = $notes;

        $this->approval_data = $approvals;

        // Periksa apakah seluruh nomor approval telah menyetujui
        $allApproved = true;
        foreach ($approvals as $item) {
            if (($item['status'] ?? 'pending') !== 'approved') {
                $allApproved = false;
                break;
            }
        }

        if ($allApproved) {
            $this->status_approval = 'approved';
            $this->approved_at = Carbon::now();
        } else {
            $this->status_approval = 'partially_approved';
        }

        return $this->save();
    }

    /**
     * Catat penolakan (reject) dari PIC tertentu.
     */
    public function recordRejection(int $approverIndex, ?string $reason = null): bool
    {
        $approvals = $this->approval_data ?? [];

        if (isset($approvals[$approverIndex])) {
            $approvals[$approverIndex]['status'] = 'rejected';
            $approvals[$approverIndex]['approved_at'] = Carbon::now()->toDateTimeString();
            $approvals[$approverIndex]['notes'] = $reason;
            $this->approval_data = $approvals;
        }

        $this->status_approval = 'rejected';
        $this->rejected_at = Carbon::now();
        $this->rejection_note = $reason;

        return $this->save();
    }

    /**
     * Hitung progres persetujuan (total PIC, yang sudah approve, dan pending).
     */
    public function getApprovalProgress(): array
    {
        $approvals = $this->approval_data ?? [];
        $total = count($approvals);
        $approved = 0;
        $rejected = 0;

        foreach ($approvals as $item) {
            if (($item['status'] ?? '') === 'approved') {
                $approved++;
            } elseif (($item['status'] ?? '') === 'rejected') {
                $rejected++;
            }
        }

        return [
            'total'    => $total,
            'approved' => $approved,
            'rejected' => $rejected,
            'pending'  => max(0, $total - $approved - $rejected),
        ];
    }

    /**
     * Kirim notifikasi WhatsApp ke seluruh atau nomor PIC spesifik beserta link approval signed.
     */
    public function sendApprovalWhatsAppNotifications(?int $specificIndex = null): array
    {
        if (empty($this->approval_data) || ! is_array($this->approval_data)) {
            $this->initializeApprovals();
            $this->refresh();
        }

        $results = [];
        $approvals = $this->approval_data ?? [];

        foreach ($approvals as $idx => $approver) {
            if ($specificIndex !== null && $specificIndex !== $idx) {
                continue;
            }

            // Jika approver ini sudah approve, tidak perlu dikirimi ulang
            if (($approver['status'] ?? 'pending') === 'approved') {
                $results[$idx] = [
                    'nomor'   => $approver['nomor'],
                    'role'    => $approver['role'],
                    'success' => true,
                    'note'    => 'Sudah disetujui sebelumnya',
                ];
                continue;
            }

            $reviewUrl = URL::temporarySignedRoute(
                'order-barang.approval.view',
                now()->addDays(14),
                ['record' => $this->id, 'approver' => $idx]
            );

            $quickApproveUrl = URL::temporarySignedRoute(
                'order-barang.approval.quick',
                now()->addDays(14),
                ['record' => $this->id, 'approver' => $idx, 'action' => 'approve']
            );

            $quickRejectUrl = URL::temporarySignedRoute(
                'order-barang.approval.quick',
                now()->addDays(14),
                ['record' => $this->id, 'approver' => $idx, 'action' => 'reject']
            );

            // Format daftar ringkas item barang
            $itemsText = '';
            $items = is_array($this->items) ? $this->items : [];
            foreach ($items as $no => $item) {
                $nomorUrut = $no + 1;
                $nama = $item['nama_barang'] ?? '-';
                $qty = $item['jumlah'] ?? 1;
                $satuan = $item['satuan'] ?? 'pcs';
                $harga = number_format((float) ($item['harga_satuan'] ?? 0), 0, ',', '.');
                $subtotal = number_format((float) ($item['total'] ?? 0), 0, ',', '.');
                $ket = ! empty($item['keterangan']) ? " (Ket: {$item['keterangan']})" : '';

                $itemsText .= "{$nomorUrut}. *{$nama}* ({$qty} {$satuan}) @ Rp {$harga} = Rp {$subtotal}{$ket}\n";
            }

            $totalPIC = count($approvals);
            $picInfo = $totalPIC > 1
                ? "Wajib Disetujui oleh {$totalPIC} PIC ({$approver['role']})"
                : "Persetujuan {$approver['role']}";

            $message = sprintf(
                "📋 *PERMINTAAN APPROVAL ORDER BARANG*\n*PT. GLOBAL MEDIA DATA PRIMA*\n\n"
                . "🎫 *No. Surat:* %s\n"
                . "👤 *Pembuat / Penanggung Jawab:* %s\n"
                . "🏢 *Departemen:* %s\n"
                . "📍 *Lokasi:* %s\n"
                . "📅 *Tanggal:* %s\n\n"
                . "📦 *Daftar Barang yang Diorder:*\n%s\n"
                . "💰 *Grand Total:* %s\n"
                . "📝 *Catatan:* %s\n\n"
                . "⚠️ *Ketentuan:* %s. Dokumen PDF resmi hanya akan terbit setelah seluruh PIC memberikan persetujuan.\n\n"
                . "Silakan klik link berikut untuk memeriksa & memberikan approval:\n\n"
                . "🔗 *1. PERIKSA & APPROVE / TOLAK (TAMPILAN LENGKAP):*\n%s\n\n"
                . "✅ *2. APPROVE CEPAT (LANGSUNG SETUJUI):*\n%s\n\n"
                . "❌ *3. TOLAK CEPAT (REJECT):*\n%s\n\n"
                . "_Pesan ini dikirimkan otomatis oleh sistem SuperNOC._",
                $this->nomor_surat ?: '-',
                $this->nama_pembuat ?: '-',
                $this->departemen ?: '-',
                $this->lokasi ?: '-',
                $this->formatted_tanggal,
                $itemsText ?: "- Tidak ada rincian item -\n",
                $this->formatted_grand_total,
                $this->catatan ?: '-',
                $picInfo,
                $reviewUrl,
                $quickApproveUrl,
                $quickRejectUrl
            );

            $sent = GoWAClient::sendText($approver['nomor'], $message);

            $results[$idx] = [
                'nomor'   => $approver['nomor'],
                'role'    => $approver['role'],
                'success' => $sent,
            ];
        }

        return $results;
    }

    public function getFormattedGrandTotalAttribute(): string
    {
        return 'Rp ' . number_format($this->grand_total ?? 0, 0, ',', '.');
    }

    public function getFormattedTanggalAttribute(): string
    {
        if (! $this->tanggal) {
            return Carbon::now()->translatedFormat('d F Y');
        }

        return Carbon::parse($this->tanggal)->translatedFormat('d F Y');
    }

    public function getApprovalStatusLabelAttribute(): string
    {
        return match ($this->status_approval) {
            'approved'           => 'Disetujui (Approved)',
            'partially_approved' => 'Disetujui Sebagian (Menunggu PIC Lain)',
            'rejected'           => 'Ditolak (Rejected)',
            default              => 'Menunggu Approval (Pending)',
        };
    }

    /**
     * Potong otomatis padding transparan kosong pada tanda tangan agar pas di tengah.
     */
    public function getCroppedTandaTanganAttribute(): ?string
    {
        return self::trimSignature($this->tanda_tangan);
    }

    public static function trimSignature(?string $dataUrl): ?string
    {
        if (empty($dataUrl)) {
            return null;
        }

        $base64 = $dataUrl;
        if (str_contains($dataUrl, 'base64,')) {
            $parts = explode('base64,', $dataUrl);
            $base64 = $parts[1];
        }

        $binary = @base64_decode($base64);
        if (! $binary) {
            return $dataUrl;
        }

        $im = @imagecreatefromstring($binary);
        if (! $im) {
            return $dataUrl;
        }

        $w = imagesx($im);
        $h = imagesy($im);
        $minX = $w;
        $maxX = -1;
        $minY = $h;
        $maxY = -1;

        // Scan pixels to find bounding box of actual ink (non-transparent, non-white)
        for ($x = 0; $x < $w; $x++) {
            for ($y = 0; $y < $h; $y++) {
                $rgba = imagecolorat($im, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F; // 0 = opaque, 127 = fully transparent
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;

                if ($alpha < 120 && ! ($r > 240 && $g > 240 && $b > 240)) {
                    if ($x < $minX) $minX = $x;
                    if ($x > $maxX) $maxX = $x;
                    if ($y < $minY) $minY = $y;
                    if ($y > $maxY) $maxY = $y;
                }
            }
        }

        if ($maxX < $minX || $maxY < $minY) {
            imagedestroy($im);
            return $dataUrl;
        }

        // Apply symmetrical padding so center of ink aligns with center of image
        $pad = 4;
        $actualPadX = max(0, min($pad, $minX, ($w - 1) - $maxX));
        $actualPadY = max(0, min($pad, $minY, ($h - 1) - $maxY));

        $cropX = $minX - $actualPadX;
        $cropY = $minY - $actualPadY;
        $cropW = ($maxX - $minX + 1) + ($actualPadX * 2);
        $cropH = ($maxY - $minY + 1) + ($actualPadY * 2);

        $cropped = imagecrop($im, [
            'x'      => $cropX,
            'y'      => $cropY,
            'width'  => $cropW,
            'height' => $cropH,
        ]);
        imagedestroy($im);

        if (! $cropped) {
            return $dataUrl;
        }

        imagesavealpha($cropped, true);
        ob_start();
        imagepng($cropped);
        $newBinary = ob_get_clean();
        imagedestroy($cropped);

        return 'data:image/png;base64,' . base64_encode($newBinary);
    }
}
