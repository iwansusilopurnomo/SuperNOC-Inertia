<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappMessage;
use App\Services\GoWAClient;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;

class WhatsappGatewayController extends Controller
{
    public function index(): Response
    {
        $endpoint = rtrim((string) config('services.gowa.endpoint', ''), '/');
        $hasToken = ! empty(config('services.gowa.token'));
        $hasBasic = ! empty(config('services.gowa.username')) && ! empty(config('services.gowa.password'));

        $status = $this->fetchGatewayStatus($endpoint);

        $recentIncoming = WhatsappMessage::query()
            ->whereRaw("coalesce(lower(json_extract(coalesce(payload, json('{}')), '$.direction')),'incoming') = 'incoming'")
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
            ->map(function (WhatsappMessage $m) {
                $payload = is_array($m->payload) ? $m->payload : [];
                $sender = $payload['push_name']
                    ?? $payload['sender_name']
                    ?? $payload['profile']['name']
                    ?? $m->from
                    ?? 'Unknown';

                return [
                    'id' => $m->id,
                    'from' => $m->from,
                    'sender_name' => $sender,
                    'body' => $m->body,
                    'created_at' => $m->created_at?->toDateTimeString(),
                ];
            })
            ->values();

        $recentOutgoing = WhatsappMessage::query()
            ->whereRaw("lower(json_extract(coalesce(payload, json('{}')), '$.direction')) = 'outgoing'")
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
            ->map(fn (WhatsappMessage $m) => [
                'id' => $m->id,
                'to' => $m->from,
                'body' => $m->body,
                'status' => $m->payload['status'] ?? 'sent',
                'created_at' => $m->created_at?->toDateTimeString(),
            ])
            ->values();

        return Inertia::render('Admin/WhatsappGateway', [
            'gateway' => [
                'endpoint' => $endpoint ?: '-',
                'auth_mode' => $hasToken ? 'Bearer Token' : ($hasBasic ? 'Basic Auth' : 'None'),
                'webhook_url' => url('/api/webhook/gowa'),
                'default_to' => (string) config('services.gowa.to', ''),
                'metro_recipients' => (string) config('services.gowa.metro_reminder_recipients', ''),
                'online' => $status['online'],
                'connected' => $status['connected'],
                'devices' => $status['devices'],
                'error' => $status['error'],
            ],
            'stats' => [
                'total_messages' => WhatsappMessage::count(),
                'today_messages' => WhatsappMessage::whereDate('created_at', today())->count(),
            ],
            'recentIncoming' => $recentIncoming,
            'recentOutgoing' => $recentOutgoing,
        ]);
    }

    public function qr(): JsonResponse
    {
        $endpoint = rtrim((string) config('services.gowa.endpoint', ''), '/');
        if ($endpoint === '') {
            return response()->json(['ok' => false, 'message' => 'Endpoint GoWA belum dikonfigurasi.'], 422);
        }

        try {
            $res = $this->gowaClient(10)->get("{$endpoint}/app/login");
            $json = $res->json();

            if (! $res->successful()) {
                return response()->json([
                    'ok' => false,
                    'message' => $json['message'] ?? ('Gagal mengambil QR (HTTP ' . $res->status() . ')'),
                ], 400);
            }

            $results = $json['results'] ?? $json;
            $qrLink = $results['qr_link'] ?? $results['qr'] ?? null;
            if ($qrLink && ! str_starts_with($qrLink, 'http') && ! str_starts_with($qrLink, 'data:')) {
                $qrLink = $endpoint . '/' . ltrim($qrLink, '/');
            }

            return response()->json([
                'ok' => true,
                'qr_link' => $qrLink,
                'qr_duration' => $results['qr_duration'] ?? 30,
                'message' => $json['message'] ?? 'QR Code siap dipindai.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Tidak dapat menghubungi server GoWA: ' . $e->getMessage(),
            ], 502);
        }
    }

    public function pairCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:25'],
        ]);

        $endpoint = rtrim((string) config('services.gowa.endpoint', ''), '/');
        if ($endpoint === '') {
            return response()->json(['ok' => false, 'message' => 'Endpoint GoWA belum dikonfigurasi.'], 422);
        }

        $phone = preg_replace('/[^0-9]/', '', $validated['phone']);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        try {
            $res = $this->gowaClient(10)->get("{$endpoint}/app/login-with-code", ['phone' => $phone]);
            $json = $res->json();

            if (! $res->successful()) {
                return response()->json([
                    'ok' => false,
                    'message' => $json['message'] ?? ('Gagal membuat pairing code (HTTP ' . $res->status() . ')'),
                ], 400);
            }

            $results = $json['results'] ?? $json;

            return response()->json([
                'ok' => true,
                'pair_code' => $results['pair_code'] ?? $results['code'] ?? null,
                'message' => $json['message'] ?? 'Pairing code berhasil dibuat.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Tidak dapat menghubungi server GoWA: ' . $e->getMessage(),
            ], 502);
        }
    }

    public function reconnect(): RedirectResponse
    {
        $endpoint = rtrim((string) config('services.gowa.endpoint', ''), '/');
        if ($endpoint === '') {
            return back()->with('error', 'Endpoint GoWA belum dikonfigurasi.');
        }

        try {
            $res = $this->gowaClient(8)->get("{$endpoint}/app/reconnect");
            if ($res->successful()) {
                return back()->with('success', 'Perintah reconnect berhasil dikirim ke GoWA.');
            }
            return back()->with('error', $res->json('message') ?? 'Gagal melakukan reconnect GoWA.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Server GoWA tidak dapat dijangkau: ' . $e->getMessage());
        }
    }

    public function logoutDevice(): RedirectResponse
    {
        $endpoint = rtrim((string) config('services.gowa.endpoint', ''), '/');
        if ($endpoint === '') {
            return back()->with('error', 'Endpoint GoWA belum dikonfigurasi.');
        }

        try {
            $res = $this->gowaClient(8)->get("{$endpoint}/app/logout");
            if ($res->successful()) {
                return back()->with('success', 'Device WhatsApp berhasil di-logout dari GoWA.');
            }
            return back()->with('error', $res->json('message') ?? 'Gagal logout device GoWA.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Server GoWA tidak dapat dijangkau: ' . $e->getMessage());
        }
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'to' => ['required', 'string', 'max:500'],
            'message' => ['required', 'string', 'max:4096'],
        ]);

        $sent = GoWAClient::sendText($validated['to'], $validated['message']);

        WhatsappMessage::create([
            'event' => 'manual_send',
            'device_id' => 'gowa-gateway',
            'from' => $validated['to'],
            'body' => $validated['message'],
            'payload' => [
                'direction' => 'outgoing',
                'status' => $sent ? 'sent' : 'failed',
                'sent_by' => auth()->user()?->name,
            ],
        ]);

        if ($sent) {
            return back()->with('success', 'Pesan WhatsApp berhasil dikirim.');
        }

        return back()->with('error', 'Gagal mengirim pesan WhatsApp. Pastikan GoWA online & device sudah terhubung.');
    }

    private function gowaClient(int $timeout = 4): PendingRequest
    {
        $req = Http::acceptJson()->timeout($timeout);
        $token = config('services.gowa.token');
        $username = config('services.gowa.username');
        $password = config('services.gowa.password');

        if (! empty($token)) {
            $req = $req->withToken($token);
        } elseif (! empty($username) && ! empty($password)) {
            $req = $req->withBasicAuth($username, $password);
        }

        return $req;
    }

    private function fetchGatewayStatus(string $endpoint): array
    {
        if ($endpoint === '') {
            return ['online' => false, 'connected' => false, 'devices' => [], 'error' => 'GOWA_API_ENDPOINT belum diatur di .env'];
        }

        try {
            $res = $this->gowaClient(3)->get("{$endpoint}/app/devices");
            if (! $res->successful()) {
                return [
                    'online' => true,
                    'connected' => false,
                    'devices' => [],
                    'error' => $res->json('message') ?? ('HTTP ' . $res->status()),
                ];
            }

            $json = $res->json();
            $rawDevices = $json['results'] ?? [];
            if (! is_array($rawDevices)) {
                $rawDevices = [];
            }

            $devices = collect($rawDevices)->map(fn ($d) => [
                'name' => $d['name'] ?? $d['push_name'] ?? 'WhatsApp Device',
                'device' => $d['device'] ?? $d['jid'] ?? '-',
            ])->values()->all();

            return [
                'online' => true,
                'connected' => count($devices) > 0,
                'devices' => $devices,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'online' => false,
                'connected' => false,
                'devices' => [],
                'error' => 'Gateway tidak terjangkau (' . $endpoint . ')',
            ];
        }
    }
}
