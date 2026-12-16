<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappDevice;
use App\Models\WhatsappMessage;
use App\Services\WhatsappGatewayService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WhatsappMessageController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $range = (string) $request->input('range', '30d');
        $direction = (string) $request->input('direction', 'all');
        $greeting = (string) $request->input('greeting', 'all');
        $device = trim((string) $request->input('device', 'all'));
        $perPage = (int) $request->input('per_page', 10);

        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }
        if (! in_array($direction, ['all', 'outgoing', 'incoming'], true)) {
            $direction = 'all';
        }
        if (! in_array($greeting, ['all', 'any', 'pagi', 'siang', 'sore', 'malam'], true)) {
            $greeting = 'all';
        }

        $baseQuery = WhatsappMessage::query()
            ->where(function (Builder $q) {
                $q->whereNull('from')
                    ->orWhere('from', 'not like', '%status@broadcast%');
            });

        if ($range === 'today') {
            $baseQuery->whereDate('created_at', today());
        } elseif ($range === '3d') {
            $baseQuery->whereBetween('created_at', [now()->subDays(3)->startOfDay(), now()->endOfDay()]);
        } elseif ($range === '30d') {
            $baseQuery->whereBetween('created_at', [now()->subDays(30)->startOfDay(), now()->endOfDay()]);
        }

        if ($device !== '' && $device !== 'all') {
            $baseQuery->where(function (Builder $q) use ($device) {
                $q->where('device_id', $device)
                    ->orWhere('payload->session_id', $device);
            });
        }

        // Compute greeting KPI counts for outgoing messages (respecting range & device filter)
        $outgoingBase = (clone $baseQuery)->where('payload->direction', 'outgoing');
        $greetingStats = [
            'pagi' => (clone $outgoingBase)->whereRaw('LOWER(body) LIKE ?', ['%selamat pagi%'])->count(),
            'siang' => (clone $outgoingBase)->whereRaw('LOWER(body) LIKE ?', ['%selamat siang%'])->count(),
            'sore' => (clone $outgoingBase)->whereRaw('LOWER(body) LIKE ?', ['%selamat sore%'])->count(),
            'malam' => (clone $outgoingBase)->whereRaw('LOWER(body) LIKE ?', ['%selamat malam%'])->count(),
        ];

        $query = clone $baseQuery;

        if ($direction === 'outgoing') {
            $query->where('payload->direction', 'outgoing');
        } elseif ($direction === 'incoming') {
            $query->where(function (Builder $q) {
                $q->whereNull('payload->direction')
                    ->orWhere('payload->direction', '!=', 'outgoing');
            });
        }

        if ($greeting === 'any') {
            $query->where(function (Builder $q) {
                $q->whereRaw('LOWER(body) LIKE ?', ['%selamat pagi%'])
                    ->orWhereRaw('LOWER(body) LIKE ?', ['%selamat siang%'])
                    ->orWhereRaw('LOWER(body) LIKE ?', ['%selamat sore%'])
                    ->orWhereRaw('LOWER(body) LIKE ?', ['%selamat malam%']);
            });
        } elseif (in_array($greeting, ['pagi', 'siang', 'sore', 'malam'], true)) {
            $query->whereRaw('LOWER(body) LIKE ?', ['%selamat ' . $greeting . '%']);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('event', 'like', "%{$search}%")
                    ->orWhere('device_id', 'like', "%{$search}%")
                    ->orWhere('from', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%")
                    ->orWhere('payload->chat_name', 'like', "%{$search}%")
                    ->orWhere('payload->group_name', 'like', "%{$search}%")
                    ->orWhere('payload->contact_name', 'like', "%{$search}%")
                    ->orWhere('payload->sender_name', 'like', "%{$search}%")
                    ->orWhere('payload->sender_real_name', 'like', "%{$search}%")
                    ->orWhere('payload->chat_jid', 'like', "%{$search}%")
                    ->orWhere('payload->chat_id', 'like', "%{$search}%")
                    ->orWhere('payload->device_name', 'like', "%{$search}%")
                    ->orWhere('payload->push_name', 'like', "%{$search}%");
            });
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $directory = WhatsappGatewayService::buildDirectoryContext();

        $records->getCollection()->transform(function (WhatsappMessage $msg) use ($directory) {
            $payload = is_array($msg->payload) ? $msg->payload : [];
            $dir = ($payload['direction'] ?? 'incoming') === 'outgoing' ? 'outgoing' : 'incoming';
            $greetingType = $payload['greeting_type'] ?? WhatsappGatewayService::detectGreeting((string) $msg->body);
            $target = WhatsappGatewayService::resolveMessageTarget($msg, $directory);

            return [
                'id' => $msg->id,
                'created_at' => ($msg->received_at ?? $msg->created_at)?->toDateTimeString(),
                'event' => $msg->event,
                'direction' => $dir,
                'source' => $payload['source'] ?? ($dir === 'outgoing' ? 'web' : 'device'),
                'greeting_type' => $greetingType,
                'device_id' => $msg->device_id,
                'device_name' => $payload['device_name'] ?? $msg->device_id ?? '-',
                'is_group' => $target['is_group'],
                'group_name' => $target['group_name'],
                'contact_name' => $target['contact_name'],
                'target_identifier' => $target['identifier'],
                'from' => $msg->from,
                'sender_name' => $target['display_name'],
                'body' => $msg->body,
                'payload' => $payload,
            ];
        });

        $devices = WhatsappDevice::query()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['session_id', 'name', 'phone', 'status'])
            ->map(fn (WhatsappDevice $d) => [
                'value' => $d->session_id,
                'label' => $d->name . ($d->phone ? ' (+' . $d->phone . ')' : ''),
            ]);

        return Inertia::render('Admin/WhatsappMessages', [
            'records' => $records,
            'devices' => $devices,
            'greetingStats' => $greetingStats,
            'filters' => [
                'search' => $search,
                'range' => $range,
                'direction' => $direction,
                'greeting' => $greeting,
                'device' => $device,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function destroy(WhatsappMessage $whatsappMessage): RedirectResponse
    {
        $whatsappMessage->delete();

        return back()->with('success', 'Pesan WhatsApp berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        WhatsappMessage::whereIn('id', $ids)->delete();

        return back()->with('success', count($ids) . ' pesan WhatsApp berhasil dihapus.');
    }
}
