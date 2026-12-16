<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\Storage;

class PurchaseOrderAttachmentController extends Controller
{
    public function downloadKesanggupan(PurchaseOrder $record, string $file)
    {
        $path = base64_decode(rawurldecode($file));

        if (! $path || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        // Try to find original filename from the record if available
        $downloadName = basename($path);

        $attachments = $record->upload_kesanggupan ?? [];
        if (! is_array($attachments)) {
            $attachments = json_decode($attachments, true) ?: [];
        }

        foreach ($attachments as $att) {
            if (is_array($att) && ((($att['path'] ?? $att['name'] ?? '') === $path) || ($att['path'] ?? '') === ltrim($path, '/'))) {
                $downloadName = $att['name'] ?? basename($att['path'] ?? $path);
                break;
            }
        }

        // Ensure filename has extension; if missing, try to detect mime type
        if (! pathinfo($downloadName, PATHINFO_EXTENSION)) {
            try {
                $mime = Storage::disk('public')->mimeType($path);
                $ext = \Symfony\Component\Mime\MimeTypes::getDefault()->getExtensions($mime)[0] ?? null;
                if ($ext) {
                    $downloadName .= '.' . $ext;
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        return Storage::disk('public')->download($path, $downloadName);
    }

    public function downloadAttachment(string $file)
    {
        $path = base64_decode(rawurldecode($file));

        if (! $path || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        $downloadName = basename($path);

        // Try detect mime and extension
        if (! pathinfo($downloadName, PATHINFO_EXTENSION)) {
            try {
                $mime = Storage::disk('public')->mimeType($path);
                $ext = \Symfony\Component\Mime\MimeTypes::getDefault()->getExtensions($mime)[0] ?? null;
                if ($ext) {
                    $downloadName .= '.' . $ext;
                }
            } catch (\Throwable $e) {
            }
        }

        return Storage::disk('public')->download($path, $downloadName);
    }

    public function previewAttachment(string $file)
    {
        $path = base64_decode(rawurldecode($file));

        if (! $path || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        $downloadName = basename($path);

        // Try detect original name/extension if possible
        try {
            $mime = Storage::disk('public')->mimeType($path);
            $ext = \Symfony\Component\Mime\MimeTypes::getDefault()->getExtensions($mime)[0] ?? null;
            if (! pathinfo($downloadName, PATHINFO_EXTENSION) && $ext) {
                $downloadName .= '.' . $ext;
            }
        } catch (\Throwable $e) {
            $mime = null;
        }

        $fullPath = Storage::disk('public')->path($path);

        return response()->file($fullPath, [
            'Content-Type' => $mime ?? 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . addslashes($downloadName) . '"',
        ]);
    }
}

