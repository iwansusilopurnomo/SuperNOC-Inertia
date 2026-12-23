<?php

namespace App\Services;

use App\Models\Operational\TroubleContact;
use App\Models\WhatsappDevice;
use App\Models\WhatsappMessage;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappGatewayService
{
    public static ?string $lastError = null;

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
        self::$lastError = null;
        $to = trim($to);
        $message = trim($message);

        if ($to === '' || $message === '') {
            self::$lastError = 'Nomor tujuan dan isi pesan wajib diisi.';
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
                $firstError = collect((array) $res->json('results', []))
                    ->first(fn ($row) => empty($row['ok']) && ! empty($row['error']))['error'] ?? null;
                self::$lastError = $firstError
                    ? (string) $firstError
                    : ((string) ($res->json('message') ?? ('HTTP ' . $res->status())));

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
                    $rowRes = $results[$idx] ?? [];
                    $msgId = $rowRes['message_id'] ?? null;
                    $resolvedJid = $rowRes['to'] ?? $target;
                    $isGroup = (bool) ($rowRes['is_group'] ?? str_contains((string) $resolvedJid, '@g.us'));
                    $chatName = $rowRes['chat_name'] ?? null;
                    $contactName = $rowRes['contact_name'] ?? ($isGroup ? null : $chatName);
                    $groupName = $rowRes['group_name'] ?? ($isGroup ? $chatName : null);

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
                            'chat_jid' => $resolvedJid,
                            'chat_name' => $chatName,
                            'contact_name' => $contactName,
                            'group_name' => $groupName,
                            'is_group' => $isGroup,
                            'sent_by' => $sentBy ?? auth()->user()?->name ?? 'Sistem SuperNOC',
                        ],
                        'received_at' => now(),
                    ]);
                }
            }

            return $ok;
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            Log::error('WA Gateway sendText exception', [
                'to' => $to,
                'session_id' => $resolvedSession,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Normalize a phone number or JID into bare digits (Indonesian 08 -> 628).
     */
    public static function normalizePhoneDigits(?string $raw): ?string
    {
        if (! filled($raw)) {
            return null;
        }
        $str = trim((string) $raw);
        if (str_contains($str, '@g.us')) {
            return null;
        }
        if (str_contains($str, '@')) {
            $str = explode('@', $str)[0];
        }
        if (str_contains($str, ':')) {
            $str = explode(':', $str)[0];
        }
        $digits = preg_replace('/\D+/', '', $str) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Fetch contact & group directory from local WA Gateway engine (cached briefly)
     * merged with local TroubleContact records and historical message names.
     *
     * @return array{contacts: array<string, string>, groups: array<string, string>, lid_to_phone: array<string, string>}
     */
    public static function buildDirectoryContext(): array
    {
        return Cache::remember('wa_gateway_directory_ctx_v1', 30, function (): array {
            $contacts = [];
            $groups = [];
            $lidToPhone = [];

            try {
                $res = self::client(2)->get(self::baseUrl() . '/directory');
                if ($res->successful() && $res->json('ok')) {
                    $contacts = (array) $res->json('contacts', []);
                    $groups = (array) $res->json('groups', []);
                    $lidToPhone = (array) $res->json('lid_to_phone', []);
                }
            } catch (\Throwable) {
                // Gateway offline — gracefully fall back to DB-only directory
            }

            // Enrich from TroubleContact records (phone -> contact name / company)
            try {
                $troubleContacts = TroubleContact::query()
                    ->select(['name', 'company', 'group_name', 'phone'])
                    ->get();

                foreach ($troubleContacts as $tc) {
                    $label = trim((string) ($tc->name ?: $tc->company ?: $tc->group_name ?: ''));
                    if ($label === '') {
                        continue;
                    }
                    if (filled($tc->company) && filled($tc->name) && strcasecmp($tc->name, $tc->company) !== 0) {
                        $label = $tc->name . ' (' . $tc->company . ')';
                    }
                    foreach ((array) $tc->phone as $rawPhone) {
                        $digits = self::normalizePhoneDigits(is_array($rawPhone) ? ($rawPhone['value'] ?? '') : (string) $rawPhone);
                        if ($digits && ! isset($contacts[$digits])) {
                            $contacts[$digits] = $label;
                            $contacts[$digits . '@s.whatsapp.net'] = $label;
                        }
                    }
                }
            } catch (\Throwable) {
                // Ignore if table unavailable in partial test environments
            }

            // Enrich from recent WhatsappMessage records that already have push_name / chat_name / group_name
            try {
                $recent = WhatsappMessage::query()
                    ->latest('id')
                    ->limit(300)
                    ->get(['from', 'payload']);

                foreach ($recent as $row) {
                    $p = is_array($row->payload) ? $row->payload : [];
                    $rawPayload = is_array($p['raw_data']['payload'] ?? null) ? $p['raw_data']['payload'] : [];
                    $chatJid = $p['chat_jid'] ?? $p['chat_id'] ?? ($rawPayload['chat_id'] ?? null);
                    $fromJid = $p['from_jid'] ?? ($rawPayload['from'] ?? null);

                    // Harvest LID -> phone mappings from historical webhook payloads
                    $lidPairs = [
                        [$rawPayload['chat_lid'] ?? null, $rawPayload['chat_id'] ?? null],
                        [$rawPayload['from_lid'] ?? null, $rawPayload['from'] ?? null],
                    ];
                    foreach ($lidPairs as [$lid, $phoneJid]) {
                        if (filled($lid) && filled($phoneJid) && ! str_contains((string) $phoneJid, '@lid')) {
                            $normLidPhone = self::normalizePhoneDigits((string) $phoneJid);
                            if ($normLidPhone) {
                                $lidStr = (string) $lid;
                                $lidBare = explode(':', explode('@', $lidStr)[0])[0];
                                $lidToPhone[$lidStr] ??= $normLidPhone;
                                if ($lidBare !== '') {
                                    $lidToPhone[$lidBare] ??= $normLidPhone;
                                }
                            }
                        }
                    }

                    $isGroup = (bool) ($p['is_group'] ?? str_contains((string) ($chatJid ?: $row->from), '@g.us'));

                    if ($isGroup && filled($chatJid)) {
                        $gName = $p['group_name'] ?? $p['chat_name'] ?? null;
                        if (filled($gName) && ! isset($groups[$chatJid])) {
                            $groups[$chatJid] = (string) $gName;
                        }
                    }

                    $cName = $p['contact_name']
                        ?? $p['push_name']
                        ?? $p['sender_real_name']
                        ?? $p['sender_name']
                        ?? ($isGroup ? null : ($p['chat_name'] ?? null));

                    if (filled($cName)) {
                        $keys = array_filter([
                            $fromJid,
                            ! $isGroup ? $chatJid : null,
                            ! $isGroup ? $row->from : null,
                            self::normalizePhoneDigits($fromJid ?: (! $isGroup ? $row->from : null)),
                        ]);
                        foreach ($keys as $k) {
                            if (! isset($contacts[$k])) {
                                $contacts[$k] = (string) $cName;
                            }
                        }
                    }
                }
            } catch (\Throwable) {
                // Ignore
            }

            return [
                'contacts' => $contacts,
                'groups' => $groups,
                'lid_to_phone' => $lidToPhone,
            ];
        });
    }

    /**
     * Resolve contact name, group name, and display labels for a WhatsappMessage record.
     *
     * @param  array{contacts: array<string, string>, groups: array<string, string>, lid_to_phone: array<string, string>}  $directory
     * @return array{is_group: bool, group_name: ?string, contact_name: ?string, display_name: string, identifier: ?string}
     */
    public static function resolveMessageTarget(WhatsappMessage $msg, array $directory): array
    {
        $payload = is_array($msg->payload) ? $msg->payload : [];
        $dir = ($payload['direction'] ?? 'incoming') === 'outgoing' ? 'outgoing' : 'incoming';

        $chatJid = (string) ($payload['chat_jid'] ?? $payload['chat_id'] ?? '');
        $fromJid = (string) ($payload['from_jid'] ?? '');
        $rawFrom = (string) ($msg->from ?? '');

        $isGroup = (bool) (
            ($payload['is_group'] ?? false)
            || str_contains($chatJid, '@g.us')
            || str_contains($rawFrom, '@g.us')
            || filled($payload['group_name'] ?? null)
        );

        $contacts = $directory['contacts'] ?? [];
        $groups = $directory['groups'] ?? [];
        $lidToPhone = $directory['lid_to_phone'] ?? [];

        // 1. Resolve Group Name (if group)
        $groupName = null;
        if ($isGroup) {
            $groupJidCandidates = array_values(array_filter([
                str_contains($chatJid, '@g.us') ? $chatJid : null,
                str_contains($rawFrom, '@g.us') ? $rawFrom : null,
            ]));

            $groupName = filled($payload['group_name'] ?? null)
                ? (string) $payload['group_name']
                : (filled($payload['chat_name'] ?? null) ? (string) $payload['chat_name'] : null);

            if (! filled($groupName)) {
                foreach ($groupJidCandidates as $gj) {
                    if (! empty($groups[$gj])) {
                        $groupName = $groups[$gj];
                        break;
                    }
                }
            }
        }

        // 2. Resolve Contact Name
        $contactName = null;
        if ($dir === 'outgoing' && ! $isGroup) {
            $contactName = filled($payload['contact_name'] ?? null)
                ? (string) $payload['contact_name']
                : (filled($payload['chat_name'] ?? null) ? (string) $payload['chat_name'] : null);
        } elseif ($dir === 'incoming') {
            $contactName = filled($payload['contact_name'] ?? null)
                ? (string) $payload['contact_name']
                : (filled($payload['push_name'] ?? null)
                    ? (string) $payload['push_name']
                    : (filled($payload['profile']['name'] ?? null)
                        ? (string) $payload['profile']['name']
                        : (filled($payload['contact']['name'] ?? null)
                            ? (string) $payload['contact']['name']
                            : (! $isGroup && filled($payload['chat_name'] ?? null)
                                ? (string) $payload['chat_name']
                                : null))));
        }

        // Also check legacy payload sender_real_name / sender_name for outgoing non-group or fallback
        if (! filled($contactName)) {
            $lookupCandidates = [];
            $primaryIds = $dir === 'outgoing' && ! $isGroup
                ? [$chatJid, $rawFrom]
                : [$fromJid, ! $isGroup ? $chatJid : '', $rawFrom];

            foreach ($primaryIds as $rawId) {
                $rawId = trim((string) $rawId);
                if ($rawId === '' || str_contains($rawId, '@g.us')) {
                    continue;
                }
                $lookupCandidates[] = $rawId;
                $bare = explode('@', $rawId)[0];
                $bare = explode(':', $bare)[0];
                if ($bare !== '') {
                    $lookupCandidates[] = $bare;
                }
                $mappedPhone = $lidToPhone[$rawId] ?? ($bare !== '' ? ($lidToPhone[$bare] ?? null) : null);
                if ($mappedPhone) {
                    $lookupCandidates[] = $mappedPhone;
                    $lookupCandidates[] = $mappedPhone . '@s.whatsapp.net';
                }
                $norm = self::normalizePhoneDigits($rawId);
                if ($norm) {
                    $lookupCandidates[] = $norm;
                    $lookupCandidates[] = $norm . '@s.whatsapp.net';
                }
            }

            foreach (array_unique($lookupCandidates) as $key) {
                if (! empty($contacts[$key])) {
                    $contactName = $contacts[$key];
                    break;
                }
            }
        }

        // Legacy fallback (e.g., seeded/GoWA outgoing messages with sender_real_name / sender_name)
        if (! filled($contactName) && ! $isGroup) {
            if (filled($payload['sender_real_name'] ?? null)) {
                $contactName = (string) $payload['sender_real_name'];
            } elseif (filled($payload['sender_name'] ?? null)) {
                $contactName = (string) $payload['sender_name'];
            }
        }

        // 3. Resolve clean phone/identifier
        $identifier = null;
        if ($isGroup) {
            $identifier = $chatJid !== '' ? $chatJid : ($rawFrom !== '' ? $rawFrom : null);
        } else {
            $idSource = $dir === 'outgoing' ? ($chatJid ?: $rawFrom) : ($fromJid ?: $rawFrom);
            $isLid = str_contains($idSource, '@lid') || str_contains($rawFrom, '@lid');
            $bare = $idSource !== '' ? explode(':', explode('@', $idSource)[0])[0] : '';
            $rawBare = $rawFrom !== '' ? explode(':', explode('@', $rawFrom)[0])[0] : '';
            $mappedPhone =
                $lidToPhone[$idSource]
                ?? ($bare !== '' ? ($lidToPhone[$bare] ?? null) : null)
                ?? ($rawBare !== '' ? ($lidToPhone[$rawBare] ?? null) : null);

            if ($mappedPhone) {
                $identifier = '+' . ltrim($mappedPhone, '+');
            } elseif ($isLid) {
                $identifier = $bare !== '' ? ('LID: ' . $bare) : ($rawFrom !== '' ? ('LID: ' . $rawFrom) : null);
            } elseif ($rawFrom !== '') {
                $digits = self::normalizePhoneDigits($rawFrom);
                $identifier = ($digits && strlen($digits) >= 9 && strlen($digits) <= 15)
                    ? ('+' . $digits)
                    : $rawFrom;
            }
        }

        // 4. Primary display name
        if ($isGroup) {
            $displayName = $groupName
                ?: ($contactName ?: ($identifier ?: 'Grup WhatsApp'));
        } else {
            $displayName = $contactName
                ?: ($identifier ?: ($rawFrom !== '' ? $rawFrom : 'unknown'));
        }

        return [
            'is_group' => $isGroup,
            'group_name' => $groupName,
            'contact_name' => $contactName,
            'display_name' => $displayName,
            'identifier' => $identifier,
        ];
    }
}
