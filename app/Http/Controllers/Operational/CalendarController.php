<?php

namespace App\Http\Controllers\Operational;

use App\Http\Controllers\Controller;
use App\Services\OperationalCalendarService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request, OperationalCalendarService $calendar): Response
    {
        $month = (string) $request->input('month', now('Asia/Jakarta')->format('Y-m'));

        return Inertia::render('Operational/Calendar', $calendar->build($month, $request->user()));
    }
}
