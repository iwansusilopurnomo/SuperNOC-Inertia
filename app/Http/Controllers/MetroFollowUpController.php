<?php

namespace App\Http\Controllers;

use App\Models\MetroFollowUpReminder;
use Illuminate\Http\Request;

class MetroFollowUpController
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
     * Tampilkan halaman view detail progress gangguan metro (bisa diakses via link WA).
     */
    public function viewProgress(Request $request, MetroFollowUpReminder $record)
    {
        if (! $this->hasValidAccess($request)) {
            return response()->view('metro-reminder.response', [
                'status'  => 'error',
                'title'   => 'Tautan Tidak Valid atau Kedaluwarsa',
                'message' => 'Tautan WhatsApp yang Anda klik sudah tidak berlaku atau sudah kedaluwarsa. Silakan hubungi tim NOC atau akses panel utama.',
                'record'  => $record,
            ], 403);
        }

        $record->load(['logs' => fn ($q) => $q->latest()]);

        return response()->view('metro-reminder.view', compact('record'));
    }

    /**
     * Tampilkan form / halaman untuk mencatat follow up / update customer.
     */
    public function showFollowUpForm(Request $request, MetroFollowUpReminder $record)
    {
        if (! $this->hasValidAccess($request)) {
            return response()->view('metro-reminder.response', [
                'status'  => 'error',
                'title'   => 'Tautan Tidak Valid atau Kedaluwarsa',
                'message' => 'Tautan WhatsApp yang Anda gunakan tidak valid. Silakan gunakan link terbaru dari pesan WhatsApp.',
                'record'  => $record,
            ], 403);
        }

        if ($record->isClosed()) {
            return response()->view('metro-reminder.response', [
                'status'  => 'info',
                'title'   => 'Gangguan Sudah Ditutup',
                'message' => "Gangguan metro ini sudah ditutup pada {$record->closed_at?->format('d/m/Y H:i')} oleh {$record->closed_by}. Notifikasi sudah berhenti.",
                'record'  => $record,
            ]);
        }

        return response()->view('metro-reminder.follow-up', compact('record'));
    }

    /**
     * Proses submit update follow up dari link WA / web.
     */
    public function processFollowUp(Request $request, MetroFollowUpReminder $record)
    {
        if (! $this->hasValidAccess($request)) {
            return response()->view('metro-reminder.response', [
                'status'  => 'error',
                'title'   => 'Tautan Tidak Valid',
                'message' => 'Tautan tidak sah atau sudah kedaluwarsa.',
                'record'  => $record,
            ], 403);
        }

        if ($record->isClosed()) {
            return response()->view('metro-reminder.response', [
                'status'  => 'info',
                'title'   => 'Gangguan Sudah Ditutup',
                'message' => "Gangguan sudah ditutup sebelumnya pada {$record->closed_at?->format('d/m/Y H:i')}.",
                'record'  => $record,
            ]);
        }

        $note = $request->input('note');
        if (blank($note)) {
            $note = 'Sudah difollow up ke vendor / customer. Menunggu update estimasi perbaikan.';
        }

        $userName = $request->input('user_name') ?: (auth()->check() ? auth()->user()->name : 'NOC via Link WA');

        $record->recordFollowUp($note, $userName);

        return response()->view('metro-reminder.response', [
            'status'  => 'success',
            'title'   => 'Berhasil Tandai Follow Up',
            'message' => "Terima kasih! Status gangguan untuk pelanggan '{$record->nama_pelanggan}' telah ditandai SUDAH DI-FU. Catatan update Anda telah tersimpan dan timer interval berikutnya telah diperbarui.",
            'record'  => $record,
        ]);
    }

    /**
     * Tampilkan form konfirmasi penutupan gangguan.
     */
    public function showCloseForm(Request $request, MetroFollowUpReminder $record)
    {
        if (! $this->hasValidAccess($request)) {
            return response()->view('metro-reminder.response', [
                'status'  => 'error',
                'title'   => 'Tautan Tidak Valid',
                'message' => 'Tautan WhatsApp sudah tidak valid atau kedaluwarsa.',
                'record'  => $record,
            ], 403);
        }

        if ($record->isClosed()) {
            return response()->view('metro-reminder.response', [
                'status'  => 'info',
                'title'   => 'Gangguan Sudah Ditutup',
                'message' => "Gangguan metro ini sudah ditutup pada {$record->closed_at?->format('d/m/Y H:i')} oleh {$record->closed_by}. Anda tidak akan menerima notifikasi lagi.",
                'record'  => $record,
            ]);
        }

        return response()->view('metro-reminder.close', compact('record'));
    }

    /**
     * Proses penutupan gangguan untuk menghentikan notifikasi WA selamanya.
     */
    public function processClose(Request $request, MetroFollowUpReminder $record)
    {
        if (! $this->hasValidAccess($request)) {
            return response()->view('metro-reminder.response', [
                'status'  => 'error',
                'title'   => 'Tautan Tidak Valid',
                'message' => 'Tautan tidak sah atau kedaluwarsa.',
                'record'  => $record,
            ], 403);
        }

        if ($record->isClosed()) {
            return response()->view('metro-reminder.response', [
                'status'  => 'info',
                'title'   => 'Gangguan Sudah Ditutup',
                'message' => "Gangguan sudah ditutup sebelumnya pada {$record->closed_at?->format('d/m/Y H:i')}.",
                'record'  => $record,
            ]);
        }

        $closingNotes = $request->input('closing_notes') ?: 'Gangguan telah selesai (Solved/Normal).';
        $userName = $request->input('user_name') ?: (auth()->check() ? auth()->user()->name : 'NOC via Link WA');

        $record->closeGangguan($closingNotes, $userName);

        return response()->view('metro-reminder.response', [
            'status'  => 'success',
            'title'   => 'Gangguan Berhasil Ditutup (CLOSED)',
            'message' => "Tiket gangguan pelanggan '{$record->nama_pelanggan}' resmi ditutup. Notifikasi reminder WhatsApp setiap 30 menit telah DIHENTIKAN.",
            'record'  => $record,
        ]);
    }
}

