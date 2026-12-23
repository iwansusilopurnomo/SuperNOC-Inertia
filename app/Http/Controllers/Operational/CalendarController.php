<?php

namespace App\Http\Controllers\Operational;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Services\GoWAClient;
use App\Services\OperationalCalendarService;
use App\Services\WhatsappGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request, OperationalCalendarService $calendar): Response
    {
        $month = (string) $request->input('month', now('Asia/Jakarta')->format('Y-m'));

        return Inertia::render('Operational/Calendar', [
            ...$calendar->build($month, $request->user()),
            'categories' => CalendarEvent::CATEGORIES,
            'presetContacts' => CalendarEvent::PRESET_CONTACTS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateEvent($request);
        $data['created_by'] = $request->user()?->id;

        CalendarEvent::create($data);

        return back()->with('success', 'Event kalender berhasil ditambahkan.');
    }

    public function update(Request $request, CalendarEvent $calendarEvent): RedirectResponse
    {
        $data = $this->validateEvent($request);

        $scheduleChanged =
            $calendarEvent->event_date?->format('Y-m-d') !== $data['event_date']
            || $calendarEvent->event_time !== $data['event_time']
            || (bool) $calendarEvent->send_wa_reminder !== (bool) $data['send_wa_reminder']
            || (array) ($calendarEvent->wa_recipients ?? []) !== (array) ($data['wa_recipients'] ?? []);

        if ($scheduleChanged) {
            $data['reminder_sent_at'] = null;
        }

        $calendarEvent->update($data);

        return back()->with('success', 'Event kalender berhasil diperbarui.');
    }

    public function destroy(CalendarEvent $calendarEvent): RedirectResponse
    {
        $calendarEvent->delete();

        return back()->with('success', 'Event kalender berhasil dihapus.');
    }

    public function testWhatsapp(CalendarEvent $calendarEvent): RedirectResponse
    {
        $recipients = array_values(array_filter(array_map(
            fn ($p) => CalendarEvent::normalizePhone((string) $p),
            (array) ($calendarEvent->wa_recipients ?? [])
        )));

        if ($recipients === []) {
            return back()->with('error', 'Event ini belum memiliki nomor WhatsApp tujuan reminder.');
        }

        $dateText = $calendarEvent->event_date
            ? $calendarEvent->event_date->translatedFormat('d F Y')
            : '-';

        $lines = [
            "🧪 *[TEST] REMINDER KALENDER OPERASIONAL*",
            "────────────────────",
            "Event     : {$calendarEvent->title}",
            "Kategori  : " . ($calendarEvent->category ?: 'Umum'),
            "Tanggal   : {$dateText}",
            "Jam       : " . ($calendarEvent->event_time ?: '-') . " WIB",
        ];

        if (filled($calendarEvent->description)) {
            $lines[] = '';
            $lines[] = "Keterangan: {$calendarEvent->description}";
        }

        $lines[] = '';
        $lines[] = '_Ini adalah pesan uji coba reminder dari Kalender Operasional SuperNOC._';

        $sent = GoWAClient::sendText($recipients, implode("\n", $lines));

        if (! $sent) {
            $detail = WhatsappGatewayService::$lastError;
            $msg = $detail
                ? "Gagal mengirim test WA: {$detail}"
                : 'Gagal mengirim test WA. Pastikan device WA Gateway berstatus Terhubung.';

            return back()->with('error', $msg);
        }

        return back()->with('success', 'Test reminder WhatsApp berhasil dikirim ke ' . count($recipients) . ' nomor.');
    }

    private function validateEvent(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(CalendarEvent::CATEGORIES)],
            'event_date' => ['required', 'date'],
            'event_time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'description' => ['nullable', 'string', 'max:2000'],
            'send_wa_reminder' => ['nullable', 'boolean'],
            'wa_recipients' => ['nullable', 'array'],
            'wa_recipients.*' => ['string', 'max:32'],
        ]);

        $data['event_time'] = ($data['event_time'] ?? '') !== '' ? $data['event_time'] : null;
        $data['send_wa_reminder'] = (bool) ($data['send_wa_reminder'] ?? false);

        $normalizedRecipients = collect($data['wa_recipients'] ?? [])
            ->map(fn ($p) => CalendarEvent::normalizePhone((string) $p))
            ->filter(fn ($p) => $p !== '')
            ->unique()
            ->values()
            ->all();

        if ($data['send_wa_reminder']) {
            if ($data['event_time'] === null) {
                throw ValidationException::withMessages([
                    'event_time' => 'Jam event wajib diisi jika reminder WhatsApp diaktifkan.',
                ]);
            }
            if ($normalizedRecipients === []) {
                throw ValidationException::withMessages([
                    'wa_recipients' => 'Pilih minimal satu nomor WhatsApp tujuan reminder.',
                ]);
            }
        }

        $data['wa_recipients'] = $data['send_wa_reminder'] ? $normalizedRecipients : null;

        return $data;
    }
}
