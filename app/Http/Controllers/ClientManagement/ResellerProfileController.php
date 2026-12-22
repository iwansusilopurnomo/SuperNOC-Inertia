<?php

namespace App\Http\Controllers\ClientManagement;

use App\Http\Controllers\Controller;
use App\Models\Reseller;
use App\Services\CustomerProfileService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ResellerProfileController extends Controller
{
    public function show(Request $request, Reseller $reseller, CustomerProfileService $profiles): Response
    {
        return Inertia::render('ClientManagement/ResellerProfile', [
            'reseller' => $reseller->only([
                'id', 'code', 'name', 'full_name', 'owner_name', 'nik', 'npwp', 'nib', 'phone', 'address',
            ]),
            'profile' => $profiles->build($reseller, $request->user()),
        ]);
    }
}
