<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappMessage;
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
        $range = (string) $request->input('range', '3d');
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = WhatsappMessage::query()
            ->whereRaw("coalesce(lower(json_extract(coalesce(payload, json('{}')), '$.direction')),'incoming') = 'incoming'")
            ->where(function (Builder $q) {
                $q->whereNull('device_id')
                    ->orWhere(function (Builder $sub) {
                        $sub->where('device_id', 'not like', '%@g.us')
                            ->where('device_id', 'not like', '%status@broadcast%');
                    });
            })
            ->where(function (Builder $q) {
                $q->whereNull('from')
                    ->orWhere(function (Builder $sub) {
                        $sub->where('from', 'not like', '%@g.us')
                            ->where('from', 'not like', '%status@broadcast%');
                    });
            })
            ->where(function (Builder $q) {
                $q->whereNull('device_id')
                    ->orWhereNull('from')
                    ->orWhereColumn('device_id', '!=', 'from');
            })
            ->where(function (Builder $q) {
                $botNumber = explode(':', (string) env('GOWA_DEVICE_ID', ''))[0];
                $botNumber = str_replace(['@s.whatsapp.net', '@lid'], '', $botNumber);
                if (filled($botNumber)) {
                    $q->where('from', '!=', $botNumber);
                }
            });

        if ($range === '3d') {
            $query->whereBetween('created_at', [now()->utc()->subDays(3)->startOfDay(), now()->utc()->endOfDay()]);
        } elseif ($range === '30d') {
            $query->whereBetween('created_at', [now()->utc()->subDays(30)->startOfDay(), now()->utc()->endOfDay()]);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('event', 'like', "%{$search}%")
                    ->orWhere('device_id', 'like', "%{$search}%")
                    ->orWhere('from', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%");
            });
        }

        $records = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $records->getCollection()->transform(function (WhatsappMessage $msg) {
            $payload = is_array($msg->payload) ? $msg->payload : [];
            $sender = filled($payload['push_name'] ?? null)
                ? $payload['push_name']
                : (filled($payload['profile']['name'] ?? null)
                    ? $payload['profile']['name']
                    : (filled($payload['contact']['name'] ?? null)
                        ? $payload['contact']['name']
                        : ($msg->from ?? 'unknown')));

            return [
                'id' => $msg->id,
                'created_at' => $msg->created_at?->toDateTimeString(),
                'event' => $msg->event,
                'device_id' => $msg->device_id,
                'from' => $msg->from,
                'sender_name' => $sender,
                'body' => $msg->body,
                'payload' => $payload,
            ];
        });

        return Inertia::render('Admin/WhatsappMessages', [
            'records' => $records,
            'filters' => [
                'search' => $search,
                'range' => $range,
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
