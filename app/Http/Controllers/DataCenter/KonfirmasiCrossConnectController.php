<?php

namespace App\Http\Controllers\DataCenter;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class KonfirmasiCrossConnectController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('DataCenter/KonfirmasiCrossConnect', [
            'pdfLibUrl' => asset('js/pdf-lib.min.js'),
        ]);
    }
}
