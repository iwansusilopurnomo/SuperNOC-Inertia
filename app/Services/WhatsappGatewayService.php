<?php

namespace App\Services;

use App\Models\WhatsappDevice;
use App\Models\WhatsappMessage;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappGatewayService
{
    public static function baseUrl(): string
    {
        return rtrim((string) config('services.wa_gateway.url', 'http://127.0.0.1:3005'), '/');
    }

    public static function client(int $timeout = 8): PendingRequest
    {
        $req = Http::acceptJson()->timeout($timeout);
        $secret = (string) config('services.wa_gateway.secret', '');
        if ($secret !== '') {
            $req = $req->withHeaders(['X-Gateway-Secret' => $secret]);
        }
        return $req;
    }

    /**
     * Check local WA Gateway engine health.
     */
    public static function health(): array
    {
        try {
            $res = self::client(2)->get(self::baseUrl() . '/health');
            if ($res->successful()) {
                return [
                    'online' => true,
                    'data' => $res->json(),
                    'error' => null,
                ];
            }
            return [
                'online' => false,
                'data' => null,
                'error' => 'HTTP ' . $res->status(),
            ];
        } catch (\Throwable $e) {
            return [
                'online' => false,
                'data' => null,
                'error' => 'Engine WA Gateway lokal belum berjalan di ' . self::baseUrl(),
            ];
        }
    }

    /**
     * Fetch live session snapshots from local WA Gateway engine and sync to whatsapp_devices table.
     */
    public static function syncDevices(): array
    {
        $liveMap = [];
        $health = self::health();

        if ($health['online']) {
            try {
                $res = self::client(3)->get(self::baseUrl() . '/sessions');
                if ($res->successful()) {
                    foreach ((array) $res->json('sessions', []) as $snap) {
                        if (! empty($snap['session_id'])) {
                            $liveMap[$snap['session_id']] = $snap;
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('WA Gateway syncDevices error: ' . $e->getMessage());
            }
        }

        $devices = WhatsappDevice::query()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        $result = [];
        foreach ($devices as $device) {
            $snap = $liveMap[$device->session_id] ?? null;
            $status = $health['online'] ? ($snap['status'] ?? 'disconnected') : 'disconnected';
            $phone = $snap['phone'] ?? ($status === 'connected' ? $device->phone : null);
            $jid = $snap['jid'] ?? ($status === 'connected' ? $device->jid : null);
            $pushName = $snap['push_name'] ?? ($status === 'connected' ? $device->push_name : null);

            $dirty = false;
            if ($device->status !== $status) {
                $device->status = $status;
                $dirty = true;
            }
            if ($status === 'connected') {
                if ($phone && $device->phone !== $phone) {
                    $device->phone = $phone;
                    $dirty = true;
                }
                if ($jid && $device->jid !== $jid) {
                    $device->jid = $jid;
                    $dirty = true;
                }
                if ($pushName && $device->push_name !== $pushName) {
                    $device->push_name = $pushName;
                    $dirty = true;
                }
                if (! $device->last_connected_at) {
                    $device->last_connected_at = now();
                    $dirty = true;
                }
            }
            if ($dirty) {
                $device->save();
            }

            $result[] = [
                'id' => $device->id,
                'session_id' => $device->session_id,
                'name' => $device->name,
                'phone' => $device->phone,
                'jid' => $device->jid,
                'push_name' => $device->push_name,
                'status' => $status,
                'qr' => $snap['qr'] ?? null,
                'last_error' => $snap['last_error'] ?? null,
                'is_default' => (bool) $device->is_default,
                'last_connected_at' => optional($device->last_connected_at)->format('d M Y, H:i'),
            ];
        }

        return [
            'online' => $health['online'],
            'health' => $health['data'],
            'error' => $health['error'],
            'devices' => $result,
        ];
    }

    /**
     * Resolve which connected device session should be used for sending.
     */
    public static function resolveActiveSessionId(?string $preferredSessionId = null): ?string
    {
        if ($preferredSessionId) {
            return $preferredSessionId;
        }

        $defaultConnected = WhatsappDevice::query()
            ->where('is_default', true)
            ->where('status', 'connected')
            ->value('session_id');

        if ($defaultConnected) {
            return $defaultConnected;
        }

        $anyConnected = WhatsappDevice::query()
            ->where('status', 'connected')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->value('session_id');

        if ($anyConnected) {
            return $anyConnected;
        }

        // Fallback: let the gateway engine pick any live connected session
        return WhatsappDevice::query()->orderByDesc('is_default')->value('session_id');
    }

    /**
     * Detect Indonesian time-of-day greeting in message body.
     */
    public static function detectGreeting(string $body): ?string
    {
        $lower = mb_strtolower($body, 'UTF-8');
        if (str_contains($lower, 'selamat pagi')) {
            return 'pagi';
        }
        if (str_contains($lower, 'selamat siang')) {
            return 'siang';
        }
        if (str_contains($lower, 'selamat sore')) {
            return 'sore';
        }
        if (str_contains($lower, 'selamat malam')) {
            return 'malam';
        }
        return null;
    }

    /**
     * Send WhatsApp text message through a connected device in this web app's WA Gateway.
     */
    public static function sendText(string $to, string $message, ?string $sessionId = null, ?string $sentBy = null): bool
    {
        $to = trim($to);
        $message = trim($message);

        if ($to === '' || $message === '') {
            return false;
        }

        $resolvedSession = self::resolveActiveSessionId($sessionId);

        try {
            $res = self::client(20)->post(self::baseUrl() . '/send', [
                'session_id' => $resolvedSession,
                'to' => $to,
                'message' => $message,
            ]);

            $ok = $res->successful() && (bool) $res->json('ok', false);
            $usedSession = $res->json('session_id') ?? $resolvedSession;
            $devicePhone = $res->json('device_phone');

            if (! $ok) {
                Log::warning('WA Gateway sendText failed', [
                    'to' => $to,
                    'session_id' => $usedSession,
                    'status' => $res->status(),
                    'body' => $res->body(),
                ]);
            }

            if ($ok) {
                $device = $usedSession
                    ? WhatsappDevice::where('session_id', $usedSession)->first()
                    : null;

                $results = (array) $res->json('results', []);
                $greetingType = self::detectGreeting($message);
                $targets = array_values(array_filter(array_map('trim', explode(',', $to))));

                foreach ($targets as $idx => $target) {
                    $msgId = $results[$idx]['message_id'] ?? null;
                    WhatsappMessage::create([
                        'event' => 'message.outgoing',
                        'device_id' => $usedSession,
                        'from' => $target,
                        'body' => $message,
                        'payload' => [
                            'direction' => 'outgoing',
                            'source' => 'web',
                            'status' => 'sent',
                            'greeting_type' => $greetingType,
                            'message_id' => $msgId,
                            'session_id' => $usedSession,
                            'device_name' => $device?->name,
                            'device_phone' => $devicePhone ?? $device?->phone,
                            'sent_by' => $sentBy ?? auth()->user()?->name ?? 'Sistem SuperNOC',
                        ],
                        'received_at' => now(),
                    ]);
                }
            }

            return $ok;
        } catch (\Throwable $e) {
            Log::error('WA Gateway sendText exception', [
                'to' => $to,
                'session_id' => $resolvedSession,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
