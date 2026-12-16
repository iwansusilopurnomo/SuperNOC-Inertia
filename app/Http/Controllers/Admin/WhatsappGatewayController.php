<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappDevice;
use App\Models\WhatsappMessage;
use App\Services\WhatsappGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WhatsappGatewayController extends Controller
{
    public function index(): Response
    {
        $synced = WhatsappGatewayService::syncDevices();
        $devices = $synced['devices'];

        $connectedCount = collect($devices)->where('status', 'connected')->count();
        $defaultDevice = collect($devices)->firstWhere('is_default', true);

        $stats = [
            'total_messages' => WhatsappMessage::count(),
            'today_messages' => WhatsappMessage::whereDate('created_at', today())->count(),
            'outgoing_count' => WhatsappMessage::where('payload->direction', 'outgoing')->count(),
            'incoming_count' => WhatsappMessage::where(function ($q) {
                $q->whereNull('payload->direction')
                    ->orWhere('payload->direction', '!=', 'outgoing');
            })->count(),
        ];

        $directory = WhatsappGatewayService::buildDirectoryContext();

        $recentOutgoing = WhatsappMessage::query()
            ->where('payload->direction', 'outgoing')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(function (WhatsappMessage $m) use ($directory) {
                $target = WhatsappGatewayService::resolveMessageTarget($m, $directory);

                return [
                    'id' => $m->id,
                    'to' => $target['display_name'],
                    'is_group' => $target['is_group'],
                    'body' => $m->body,
                    'status' => $m->payload['status'] ?? 'sent',
                    'device_name' => $m->payload['device_name'] ?? null,
                    'device_phone' => $m->payload['device_phone'] ?? null,
                    'sent_by' => $m->payload['sent_by'] ?? 'Sistem',
                    'time' => optional($m->received_at ?? $m->created_at)->format('d M Y, H:i'),
                ];
            });

        $recentIncoming = WhatsappMessage::query()
            ->where(function ($q) {
                $q->whereNull('payload->direction')
                    ->orWhere('payload->direction', '!=', 'outgoing');
            })
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(function (WhatsappMessage $m) use ($directory) {
                $target = WhatsappGatewayService::resolveMessageTarget($m, $directory);

                return [
                    'id' => $m->id,
                    'from' => $target['is_group'] && $target['group_name']
                        ? $target['group_name']
                        : ($target['identifier'] ?? $m->from),
                    'push_name' => $target['contact_name'] ?? ($m->payload['push_name'] ?? null),
                    'is_group' => $target['is_group'],
                    'device_name' => $m->payload['device_name'] ?? null,
                    'body' => $m->body,
                    'time' => optional($m->received_at ?? $m->created_at)->format('d M Y, H:i'),
                ];
            });

        return Inertia::render('Admin/WhatsappGateway', [
            'engine' => [
                'online' => $synced['online'],
                'url' => WhatsappGatewayService::baseUrl(),
                'uptime_seconds' => $synced['health']['uptime_seconds'] ?? null,
                'error' => $synced['error'],
                'connected_count' => $connectedCount,
                'total_devices' => count($devices),
                'default_device_name' => $defaultDevice['name'] ?? null,
                'default_device_status' => $defaultDevice['status'] ?? null,
            ],
            'devices' => $devices,
            'presets' => [
                'default_to' => (string) config('services.wa_gateway.default_to', ''),
                'metro_recipients' => (string) config('services.wa_gateway.metro_reminder_recipients', ''),
            ],
            'stats' => $stats,
            'recentOutgoing' => $recentOutgoing,
            'recentIncoming' => $recentIncoming,
        ]);
    }

    /**
     * Add a new WhatsApp device slot in database.
     */
    public function storeDevice(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'is_default' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama device wajib diisi.',
        ]);

        $isFirst = WhatsappDevice::count() === 0;
        $makeDefault = $isFirst || (bool) ($data['is_default'] ?? false);

        if ($makeDefault) {
            WhatsappDevice::query()->update(['is_default' => false]);
        }

        $slug = Str::slug($data['name'], '_');
        $sessionId = ($slug ? substr($slug, 0, 24) : 'device') . '_' . Str::lower(Str::random(6));

        WhatsappDevice::create([
            'session_id' => $sessionId,
            'name' => trim($data['name']),
            'status' => 'disconnected',
            'is_default' => $makeDefault,
        ]);

        return back()->with('success', 'Device "' . trim($data['name']) . '" berhasil ditambahkan. Silakan klik Hubungkan untuk scan QR.');
    }

    /**
     * Set a device as the default sender for all automatic SuperNOC WhatsApp notifications.
     */
    public function setDefault(WhatsappDevice $device): RedirectResponse
    {
        WhatsappDevice::query()->update(['is_default' => false]);
        $device->update(['is_default' => true]);

        return back()->with('success', 'Device "' . $device->name . '" ditetapkan sebagai device utama pengiriman WA sistem.');
    }

    /**
     * Start / connect a device session and return current status + QR data URL (JSON).
     */
    public function connectDevice(WhatsappDevice $device): JsonResponse
    {
        try {
            $res = WhatsappGatewayService::client(15)
                ->post(WhatsappGatewayService::baseUrl() . '/sessions/' . $device->session_id . '/connect', [
                    'force' => false,
                ]);

            if (! $res->successful()) {
                return response()->json([
                    'ok' => false,
                    'message' => $res->json('message') ?? ('HTTP ' . $res->status()),
                ], 422);
            }

            $session = (array) $res->json('session', []);
            $status = $session['status'] ?? 'connecting';

            $device->status = $status;
            if ($status === 'connected') {
                $device->phone = $session['phone'] ?? $device->phone;
                $device->jid = $session['jid'] ?? $device->jid;
                $device->push_name = $session['push_name'] ?? $device->push_name;
                $device->last_connected_at = now();
            }
            $device->save();

            return response()->json([
                'ok' => true,
                'session' => $session,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Engine WA Gateway lokal tidak dapat dijangkau: ' . $e->getMessage(),
            ], 502);
        }
    }

    /**
     * Poll current session status & QR code for a device (JSON).
     */
    public function deviceStatus(WhatsappDevice $device): JsonResponse
    {
        try {
            $res = WhatsappGatewayService::client(4)
                ->get(WhatsappGatewayService::baseUrl() . '/sessions/' . $device->session_id);

            if (! $res->successful()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gagal membaca status sesi.',
                ], 422);
            }

            $session = (array) $res->json('session', []);
            $status = $session['status'] ?? 'disconnected';

            $device->status = $status;
            if ($status === 'connected') {
                $device->phone = $session['phone'] ?? $device->phone;
                $device->jid = $session['jid'] ?? $device->jid;
                $device->push_name = $session['push_name'] ?? $device->push_name;
                $device->last_connected_at = $device->last_connected_at ?? now();
            }
            $device->save();

            return response()->json([
                'ok' => true,
                'session' => $session,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Engine WA Gateway offline.',
            ], 502);
        }
    }

    /**
     * Request an 8-digit pairing code for a device (JSON).
     */
    public function pairCode(Request $request, WhatsappDevice $device): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:25'],
        ], [
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        try {
            $res = WhatsappGatewayService::client(20)
                ->post(WhatsappGatewayService::baseUrl() . '/sessions/' . $device->session_id . '/pair-code', [
                    'phone' => $data['phone'],
                ]);

            if (! $res->successful()) {
                return response()->json([
                    'ok' => false,
                    'message' => $res->json('message') ?? ('HTTP ' . $res->status()),
                ], 422);
            }

            return response()->json([
                'ok' => true,
                'pair_code' => $res->json('pair_code'),
                'already_connected' => (bool) $res->json('already_connected', false),
                'session' => $res->json('session'),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal meminta pairing code: ' . $e->getMessage(),
            ], 502);
        }
    }

    /**
     * Logout & disconnect a device session.
     */
    public function logoutDevice(WhatsappDevice $device): RedirectResponse
    {
        try {
            WhatsappGatewayService::client(10)
                ->post(WhatsappGatewayService::baseUrl() . '/sessions/' . $device->session_id . '/logout');
        } catch (\Throwable) {
            // Even if engine is offline, mark disconnected in DB
        }

        $device->update([
            'status' => 'disconnected',
            'phone' => null,
            'jid' => null,
            'push_name' => null,
        ]);

        return back()->with('success', 'Sesi device "' . $device->name . '" berhasil diputus.');
    }

    /**
     * Delete a device from DB and remove its session folder.
     */
    public function destroyDevice(WhatsappDevice $device): RedirectResponse
    {
        try {
            WhatsappGatewayService::client(10)
                ->delete(WhatsappGatewayService::baseUrl() . '/sessions/' . $device->session_id);
        } catch (\Throwable) {
            // Ignore engine offline error when removing DB record
        }

        $wasDefault = $device->is_default;
        $name = $device->name;
        $device->delete();

        if ($wasDefault) {
            $next = WhatsappDevice::orderBy('id')->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        return back()->with('success', 'Device "' . $name . '" berhasil dihapus.');
    }

    /**
     * Send a WhatsApp text message via a selected (or default) connected device.
     */
    public function sendMessage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'session_id' => ['nullable', 'string', 'max:64'],
            'to' => ['required', 'string', 'max:1000'],
            'message' => ['required', 'string', 'max:4096'],
        ], [
            'to.required' => 'Nomor tujuan wajib diisi.',
            'message.required' => 'Isi pesan wajib diisi.',
        ]);

        $sent = WhatsappGatewayService::sendText(
            $data['to'],
            $data['message'],
            $data['session_id'] ?: null,
            auth()->user()?->name
        );

        if (! $sent) {
            return back()->with('error', 'Gagal mengirim pesan WhatsApp. Pastikan minimal 1 device berstatus Terhubung di WA Gateway.');
        }

        return back()->with('success', 'Pesan WhatsApp berhasil dikirim via device WA Gateway.');
    }
}
