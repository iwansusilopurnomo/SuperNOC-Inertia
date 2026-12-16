<?php

namespace App\Http\Controllers;

use App\Models\DataCenterVisit;
use Illuminate\Http\Request;

class DataCenterVisitApprovalController
{
    public function respond(Request $request, DataCenterVisit $record, string $action)
    {
        if (! $request->hasValidSignature()) {
            return response('Invalid or expired link', 403);
        }

        if (! in_array($action, ['approve', 'reject'])) {
            return response('Invalid action', 400);
        }

        $status = $action === 'approve' ? 'approved' : 'rejected';

        $record->status_kunjungan = $status;
        $record->save();

        if ($action === 'approve') {
            $title = 'Terima kasih telah melakukan approve';
            $message = 'Kunjungan telah disetujui. Kami akan memproses sesuai jadwal.';
        } else {
            $title = 'Permintaan ditolak';
            $message = 'Terima kasih. Permintaan kunjungan telah ditolak. Silakan sesuaikan informasi yang diperlukan atau hubungi pihak terkait.';
        }

        return response()->view('approval.response', compact('title', 'message', 'status'));
    }
}