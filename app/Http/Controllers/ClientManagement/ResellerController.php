<?php

namespace App\Http\Controllers\ClientManagement;

use App\Http\Controllers\Controller;
use App\Models\Reseller;
use App\Services\ResellerSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ResellerController extends Controller
{
    public function index(Request $request, ResellerSyncService $syncService): Response|RedirectResponse
    {
        $apiError = null;

        if ($request->boolean('refresh')) {
            $syncResult = $syncService->sync();
            if ($syncResult['ok']) {
                return redirect('/data-reseller')->with(
                    'success',
                    "Berhasil sync {$syncResult['count']} data reseller ke database."
                );
            }
            $apiError = $syncResult['error'];
        } else {
            $staleResult = $syncService->syncIfStale();
            if ($staleResult !== null && ! $staleResult['ok']) {
                $apiError = $staleResult['error'];
            }
        }

        $search = trim((string) $request->input('search', ''));
        $category = (string) $request->input('category', '');
        $sort = (string) $request->input('sort', 'code');
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        // Fast DB counts
        $totalAll = Reseller::count();
        $totalSub = Reseller::where('code', 'like', 'SUB%')->count();
        $totalCor = Reseller::where('code', 'like', 'COR%')->count();
        $lastSyncRaw = Reseller::max('synced_at');
        $lastSyncedAt = $lastSyncRaw
            ? Carbon::parse($lastSyncRaw)->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
            : null;

        $query = Reseller::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($category !== '') {
            $query->where('code', 'like', "{$category}%");
        }

        $sortColumn = match ($sort) {
            'id', 'code' => 'code',
            'name' => 'name',
            'owner_name' => 'owner_name',
            default => 'code',
        };

        $resellers = $query
            ->orderBy($sortColumn, $dir)
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('ClientManagement/Resellers', [
            'resellers' => $resellers,
            'filters' => [
                'search' => $search,
                'category' => $category,
                'sort' => $sortColumn,
                'dir' => $dir,
                'per_page' => $perPage,
            ],
            'stats' => [
                'total' => $totalAll,
                'sub' => $totalSub,
                'cor' => $totalCor,
            ],
            'lastSyncedAt' => $lastSyncedAt,
            'apiError' => $apiError,
        ]);
    }
}
