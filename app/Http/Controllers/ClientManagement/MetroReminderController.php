<?php

namespace App\Http\Controllers\ClientManagement;

use App\Http\Controllers\Controller;
use App\Models\DaftarMetro;
use App\Models\MetroFollowUpReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class MetroReminderController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');
        $followedUp = (string) $request->input('is_followed_up', '');
        $metro = (string) $request->input('nama_metro', '');
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = MetroFollowUpReminder::query()->with(['logs' => fn ($q) => $q->limit(15)]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('nama_metro', 'like', "%{$search}%")
                    ->orWhere('site_metro', 'like', "%{$search}%")
                    ->orWhere('nomor_tiket', 'like', "%{$search}%")
                    ->orWhere('deskripsi_kendala', 'like', "%{$search}%");
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($followedUp !== '') {
            $query->where('is_followed_up', $followedUp === '1');
        }

        if ($metro !== '') {
            $query->where('nama_metro', $metro);
        }

        $records = $query
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('started_at')
            ->paginate($perPage)
            ->withQueryString();

        $records->getCollection()->transform(function (MetroFollowUpReminder $item) {
            $item->setAttribute('duration_string', $item->duration_string);
            return $item;
        });

        $metroOptions = collect(array_keys(DaftarMetro::getKnownMetros()))
            ->merge(MetroFollowUpReminder::whereNotNull('nama_metro')->where('nama_metro', '!=', '')->distinct()->pluck('nama_metro'))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $metroCircuits = DaftarMetro::query()
            ->select(['id', 'id_metro', 'nama_pelanggan', 'nama_metro', 'site_metro'])
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $defaultRecipients = config('services.gowa.metro_reminder_recipients')
            ?: '+62 812-7272-7953, +62 838-0634-7718, +62 895-0944-1945, +62 856-4311-1309';

        return Inertia::render('ClientManagement/MetroReminders', [
            'records' => $records,
            'metroOptions' => $metroOptions,
            'metroCircuits' => $metroCircuits,
            'defaultRecipients' => $defaultRecipients,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'is_followed_up' => $followedUp,
                'nama_metro' => $metro,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        MetroFollowUpReminder::create([
            ...$validated,
            'created_by' => $request->user()?->name ?? 'NOC',
        ]);

        Cache::forget('react_dashboard_summary');
        return back()->with('success', 'Reminder FU Metro berhasil dibuat (tiket Activity Log otomatis ditautkan).');
    }

    public function update(Request $request, MetroFollowUpReminder $metroReminder): RedirectResponse
    {
        $metroReminder->update($this->validatePayload($request));
        Cache::forget('react_dashboard_summary');
        return back()->with('success', 'Reminder FU Metro berhasil diperbarui.');
    }

    public function sendWaNow(MetroFollowUpReminder $metroReminder): RedirectResponse
    {
        $sent = $metroReminder->sendWhatsAppNotification();
        if ($sent) {
            return back()->with('success', "Notifikasi WhatsApp untuk {$metroReminder->nama_pelanggan} berhasil dikirim.");
        }
        return back()->with('error', 'Gagal mengirim notifikasi WhatsApp. Periksa konfigurasi GoWA & nomor tujuan.');
    }

    public function checkSchedule(): RedirectResponse
    {
        Artisan::call('metro:send-reminders');
        return back()->with('success', 'Pemeriksaan jadwal reminder WhatsApp (30 menit) selesai dijalankan.');
    }

    public function followUp(Request $request, MetroFollowUpReminder $metroReminder): RedirectResponse
    {
        $validated = $request->validate([
            'user_name' => ['nullable', 'string', 'max:255'],
            'note' => ['required', 'string'],
        ]);

        $metroReminder->recordFollowUp($validated['note'], $validated['user_name'] ?: $request->user()?->name);

        return back()->with('success', 'Status berhasil ditandai SUDAH DI-FU.');
    }

    public function close(Request $request, MetroFollowUpReminder $metroReminder): RedirectResponse
    {
        $validated = $request->validate([
            'user_name' => ['nullable', 'string', 'max:255'],
            'closing_notes' => ['nullable', 'string'],
        ]);

        $metroReminder->closeGangguan($validated['closing_notes'] ?? null, $validated['user_name'] ?: $request->user()?->name);
        Cache::forget('react_dashboard_summary');

        return back()->with('success', 'Gangguan Metro ditutup. Notifikasi WA dihentikan.');
    }

    public function destroy(MetroFollowUpReminder $metroReminder): RedirectResponse
    {
        $metroReminder->delete();
        Cache::forget('react_dashboard_summary');

        return back()->with('success', 'Reminder FU Metro berhasil dihapus.');
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'nama_metro' => ['required', 'string', 'max:255'],
            'id_metro' => ['nullable', 'string', 'max:255'],
            'site_metro' => ['nullable', 'string', 'max:255'],
            'nomor_tiket' => ['nullable', 'string', 'max:255'],
            'started_at' => ['nullable', 'date'],
            'deskripsi_kendala' => ['required', 'string'],
            'interval_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'status' => ['nullable', 'in:open,closed'],
            'wa_recipients' => ['nullable', 'string'],
        ]);
    }
}
