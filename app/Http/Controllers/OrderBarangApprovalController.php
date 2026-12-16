<?php

namespace App\Http\Controllers;

use App\Models\OrderBarang;
use Illuminate\Http\Request;

class OrderBarangApprovalController extends Controller
{
    /**
     * Validasi tanda tangan signed URL (mendukung absolute, relative URL di belakang proxy, dan user login).
     */
    protected function hasValidAccess(Request $request): bool
    {
        return $request->hasValidSignature()
            || $request->hasValidRelativeSignature()
            || auth()->check();
    }

    /**
     * Tampilkan halaman peninjauan barang lengkap bagi PIC yang membuka link WhatsApp.
     */
    public function showReview(Request $request, OrderBarang $record, int $approver)
    {
        if (! $this->hasValidAccess($request)) {
            return response()->view('order-barang.approval-result', [
                'status'  => 'expired',
                'title'   => 'Tautan Tidak Valid atau Kedaluwarsa',
                'message' => 'Tautan WhatsApp approval yang Anda klik sudah kedaluwarsa atau tidak sah. Silakan hubungi pembuat pengajuan atau tim admin.',
                'record'  => $record,
            ], 403);
        }

        $approvals = $record->approval_data ?? [];
        if (! isset($approvals[$approver])) {
            return response()->view('order-barang.approval-result', [
                'status'  => 'error',
                'title'   => 'Data PIC Tidak Ditemukan',
                'message' => 'Indeks PIC approval tidak sesuai dengan data pengajuan ini.',
                'record'  => $record,
            ], 404);
        }

        $currentApprover = $approvals[$approver];

        return view('order-barang.approval', [
            'record'          => $record,
            'approverIndex'   => $approver,
            'currentApprover' => $currentApprover,
            'approvals'       => $approvals,
        ]);
    }

    /**
     * Proses keputusan persetujuan atau penolakan dari form review PIC.
     */
    public function processApproval(Request $request, OrderBarang $record, int $approver)
    {
        if (! $this->hasValidAccess($request)) {
            return response()->view('order-barang.approval-result', [
                'status'  => 'expired',
                'title'   => 'Tautan Kedaluwarsa',
                'message' => 'Sesi formulir ini sudah tidak valid. Silakan gunakan link terbaru dari WhatsApp.',
                'record'  => $record,
            ], 403);
        }

        $action = $request->input('action', 'approve');
        $approvals = $record->approval_data ?? [];

        if (! isset($approvals[$approver])) {
            return redirect()->back()->with('error', 'Data PIC tidak ditemukan.');
        }

        $picRole = $approvals[$approver]['role'] ?? "PIC #" . ($approver + 1);

        if ($action === 'approve') {
            $notes = $request->input('notes');
            $record->recordApproval($approver, $notes);
            $record->refresh();

            if ($record->isFullyApproved()) {
                $title = 'Permintaan Barang Berhasil Disetujui Sepenuhnya!';
                $message = "Terima kasih, {$picRole}. Seluruh PIC yang berwenang telah memberikan persetujuan. Dokumen PDF resmi FORM PERMINTAAN BARANG kini telah terbit dan dapat diunduh/dicetak.";
                $status = 'approved';
            } else {
                $title = "Persetujuan {$picRole} Berhasil Dicatat";
                $message = "Terima kasih atas persetujuan Anda. Permintaan ini memerlukan persetujuan dari 2 PIC. Dokumen PDF resmi akan otomatis aktif setelah PIC lainnya memberikan persetujuan.";
                $status = 'partially_approved';
            }
        } else {
            $reason = $request->input('reason', 'Ditolak oleh PIC');
            $record->recordRejection($approver, $reason);
            $record->refresh();

            $title = 'Permintaan Barang Telah Ditolak';
            $message = "Permintaan order barang ini telah ditolak oleh {$picRole}. Alasan penolakan: '{$reason}'. Dokumen PDF tidak akan diterbitkan.";
            $status = 'rejected';
        }

        return response()->view('order-barang.approval-result', [
            'status'  => $status,
            'title'   => $title,
            'message' => $message,
            'record'  => $record,
        ]);
    }

    /**
     * Tindakan cepat langsung (Quick Approve / Quick Reject) langsung dari klik link pesan WhatsApp.
     */
    public function quickAction(Request $request, OrderBarang $record, int $approver, string $action)
    {
        if (! $this->hasValidAccess($request)) {
            return response()->view('order-barang.approval-result', [
                'status'  => 'expired',
                'title'   => 'Tautan Tidak Valid atau Kedaluwarsa',
                'message' => 'Tautan persetujuan WhatsApp yang Anda klik sudah kedaluwarsa atau tidak sah.',
                'record'  => $record,
            ], 403);
        }

        $approvals = $record->approval_data ?? [];
        if (! isset($approvals[$approver])) {
            return response()->view('order-barang.approval-result', [
                'status'  => 'error',
                'title'   => 'PIC Tidak Ditemukan',
                'message' => 'Indeks data approval tidak valid.',
                'record'  => $record,
            ], 404);
        }

        $picRole = $approvals[$approver]['role'] ?? "PIC #" . ($approver + 1);

        if ($action === 'approve') {
            $record->recordApproval($approver, 'Quick approve via WhatsApp link');
            $record->refresh();

            if ($record->isFullyApproved()) {
                $title = 'Persetujuan Penuh Berhasil!';
                $message = "Terima kasih, {$picRole}. Seluruh nomor PIC yang berwenang telah memberikan persetujuan. Dokumen PDF resmi kini telah diterbitkan.";
                $status = 'approved';
            } else {
                $title = "Persetujuan {$picRole} Berhasil";
                $message = "Persetujuan Anda telah dicatat. Permintaan ini membutuhkan persetujuan dari PIC berikutnya sebelum PDF resmi dapat diterbitkan.";
                $status = 'partially_approved';
            }
        } elseif ($action === 'reject') {
            $record->recordRejection($approver, 'Quick reject via WhatsApp link');
            $record->refresh();

            $title = 'Permintaan Barang Ditolak';
            $message = "Permintaan order barang telah resmi ditolak oleh {$picRole}. Dokumen PDF tidak akan diterbitkan.";
            $status = 'rejected';
        } else {
            return response('Aksi tidak dikenali', 400);
        }

        return response()->view('order-barang.approval-result', [
            'status'  => $status,
            'title'   => $title,
            'message' => $message,
            'record'  => $record,
        ]);
    }
}

