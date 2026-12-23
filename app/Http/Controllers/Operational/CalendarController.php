<?php

namespace App\Http\Controllers\Operational;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Services\OperationalCalendarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        $calendarEvent->update($this->validateEvent($request));

        return back()->with('success', 'Event kalender berhasil diperbarui.');
    }

    public function destroy(CalendarEvent $calendarEvent): RedirectResponse
    {
        $calendarEvent->delete();

        return back()->with('success', 'Event kalender berhasil dihapus.');
    }

    private function validateEvent(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(CalendarEvent::CATEGORIES)],
            'event_date' => ['required', 'date'],
            'event_time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['event_time'] = ($data['event_time'] ?? '') !== '' ? $data['event_time'] : null;

        return $data;
    }
}
