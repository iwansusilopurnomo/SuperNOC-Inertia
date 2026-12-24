<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeAdmin($request);

        $search = trim((string) $request->input('search', ''));
        $type = (string) $request->input('type', '');
        $status = (string) $request->input('status', '');
        $perPage = min(100, max(5, (int) $request->input('per_page', 10)));

        $query = Announcement::query()
            ->with('creator:id,name')
            ->withCount('readers')
            ->latest('published_at')
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', "%{$search}%")
                    ->orWhere('version', 'LIKE', "%{$search}%")
                    ->orWhere('content', 'LIKE', "%{$search}%");
            });
        }

        if ($type !== '' && in_array($type, Announcement::TYPES, true)) {
            $query->where('type', $type);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        } elseif ($status === 'popup') {
            $query->visiblePopup();
        }

        $records = $query->paginate($perPage)->withQueryString()->through(function (Announcement $row) {
            return [
                'id' => $row->id,
                'title' => $row->title,
                'version' => $row->version,
                'type' => $row->type,
                'content' => $row->content,
                'is_active' => (bool) $row->is_active,
                'show_as_popup' => (bool) $row->show_as_popup,
                'published_at' => $row->published_at?->format('Y-m-d'),
                'expires_at' => $row->expires_at?->format('Y-m-d'),
                'creator_name' => $row->creator?->name,
                'readers_count' => (int) $row->readers_count,
                'created_at' => $row->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
            ];
        });

        $stats = [
            'total' => Announcement::count(),
            'active' => Announcement::where('is_active', true)->count(),
            'popup' => Announcement::visiblePopup()->count(),
            'inactive' => Announcement::where('is_active', false)->count(),
        ];

        return Inertia::render('Admin/Announcements', [
            'records' => $records,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'type' => $type,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $data = $this->validateAnnouncement($request);
        $data['created_by'] = $request->user()?->id;

        Announcement::create($data);

        return back()->with('success', 'Pengumuman / notifikasi update berhasil ditambahkan.');
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $data = $this->validateAnnouncement($request);
        $announcement->update($data);

        return back()->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function toggleActive(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $announcement->update(['is_active' => ! $announcement->is_active]);

        return back()->with(
            'success',
            $announcement->is_active ? 'Pengumuman diaktifkan.' : 'Pengumuman dinonaktifkan.'
        );
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $announcement->delete();

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }

    public function markRead(Request $request, Announcement $announcement): RedirectResponse
    {
        $userId = $request->user()?->id;
        if (! $userId) {
            return back();
        }

        DB::table('system_announcement_reads')->updateOrInsert(
            ['announcement_id' => $announcement->id, 'user_id' => $userId],
            ['read_at' => now()]
        );

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $userId = $request->user()?->id;
        if (! $userId) {
            return back();
        }

        $ids = Announcement::query()
            ->visiblePopup()
            ->unreadBy($userId)
            ->pluck('id');

        $now = now();
        foreach ($ids as $id) {
            DB::table('system_announcement_reads')->updateOrInsert(
                ['announcement_id' => $id, 'user_id' => $userId],
                ['read_at' => $now]
            );
        }

        return back();
    }

    private function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('super_admin'), 403);
    }

    private function validateAnnouncement(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'version' => ['nullable', 'string', 'max:40'],
            'type' => ['required', Rule::in(Announcement::TYPES)],
            'content' => ['required', 'string', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
            'show_as_popup' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:published_at'],
        ]);

        $data['version'] = ($data['version'] ?? '') !== '' ? trim((string) $data['version']) : null;
        $data['is_active'] = (bool) ($data['is_active'] ?? true);
        $data['show_as_popup'] = (bool) ($data['show_as_popup'] ?? true);
        $data['published_at'] = ($data['published_at'] ?? '') !== ''
            ? $data['published_at']
            : Carbon::now('Asia/Jakarta')->toDateString();
        $data['expires_at'] = ($data['expires_at'] ?? '') !== '' ? $data['expires_at'] : null;

        return $data;
    }
}
