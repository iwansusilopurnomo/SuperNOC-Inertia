<?php

namespace App\Http\Controllers\ClientManagement;

use App\Http\Controllers\Controller;
use App\Models\DaftarMetro;
use App\Models\Email;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class EmailController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');
        $metro = (string) $request->input('nama_metro', '');
        $perPage = min(100, max(10, (int) $request->input('per_page', 10)));

        $query = Email::query()->with('user:id,name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('judul_email', 'like', "%{$search}%")
                    ->orWhere('email_penerima', 'like', "%{$search}%")
                    ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('nama_metro', 'like', "%{$search}%")
                    ->orWhere('id_metro', 'like', "%{$search}%");
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($metro !== '') {
            $query->where('nama_metro', $metro);
        }

        $records = $query
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        $metroOptions = collect(['FiberStar', 'ICON+'])
            ->merge(DaftarMetro::whereNotNull('nama_metro')->where('nama_metro', '!=', '')->distinct()->pluck('nama_metro'))
            ->merge(Email::whereNotNull('nama_metro')->where('nama_metro', '!=', '')->distinct()->pluck('nama_metro'))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $metroCircuits = DaftarMetro::query()
            ->select(['id', 'id_metro', 'nama_pelanggan', 'nama_metro'])
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $recipientHistory = Email::query()
            ->whereNotNull('email_penerima')
            ->where('email_penerima', '!=', '')
            ->distinct()
            ->pluck('email_penerima')
            ->values()
            ->all();

        return Inertia::render('ClientManagement/Emails', [
            'records' => $records,
            'metroOptions' => $metroOptions,
            'metroCircuits' => $metroCircuits,
            'recipientHistory' => $recipientHistory,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'nama_metro' => $metro,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);
        Email::create([
            ...$data,
            'status' => 'draft',
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'Draft email berhasil disimpan.');
    }

    public function update(Request $request, Email $email): RedirectResponse
    {
        $email->update($this->validatePayload($request));
        return back()->with('success', 'Data email berhasil diperbarui.');
    }

    public function sendEmail(Request $request, Email $email): RedirectResponse
    {
        try {
            Mail::send([], [], function ($message) use ($email, $request) {
                $senderName = $request->user()?->name ?? config('mail.from.name', 'Iwan Susilo Purnomo');
                $senderEmail = config('mail.from.address', 'iwan.susilo@gmdp.net.id');

                $message->from($senderEmail, $senderName)
                    ->to($email->email_penerima)
                    ->subject($email->judul_email);

                if (! empty($email->cc_email) && is_array($email->cc_email)) {
                    $validCcs = array_filter($email->cc_email);
                    if (! empty($validCcs)) {
                        $message->cc($validCcs);
                    }
                }

                $htmlBody = $email->deskripsi_email ?: '<p>(Tanpa isi pesan)</p>';
                $message->html($htmlBody);
            });

            $email->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            return back()->with('success', "Email ke {$email->email_penerima} berhasil dikirim.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim email: ' . $e->getMessage());
        }
    }

    public function destroy(Email $email): RedirectResponse
    {
        $email->delete();
        return back()->with('success', 'Data email berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $deleted = Email::whereIn('id', $validated['ids'])->delete();
        return back()->with('success', "{$deleted} data email berhasil dihapus.");
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'nama_metro' => ['required', 'string', 'max:255'],
            'id_metro' => ['required', 'string', 'max:255'],
            'nama_pelanggan' => ['nullable', 'string', 'max:255'],
            'daftar_metro_id' => ['nullable', 'integer'],
            'email_penerima' => ['required', 'email', 'max:255'],
            'cc_email' => ['nullable', 'string'],
            'judul_email' => ['required', 'string', 'max:255'],
            'deskripsi_email' => ['required', 'string'],
        ]);

        $cc = [];
        if (! empty($validated['cc_email'])) {
            $cc = array_values(array_filter(array_map('trim', explode(',', $validated['cc_email']))));
        }

        $validated['cc_email'] = $cc;
        return $validated;
    }
}
