<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WhatsappMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;

class GoWAWebhookController extends Controller
{
    public function receive(Request $request): JsonResponse
    {
        Log::info('GoWA webhook hit', [
            'ip' => $request->ip(), 
            'content_type' => $request->header('Content-Type')
        ]);

        if ($request->isMethod('get')) {
            return response()->json(['ok' => true, 'message' => 'webhook endpoint (GET)'], 200);
        }

        $rawBody = $request->getContent();
        $data = $request->json()->all();

        if (empty($data) && is_string($rawBody) && $rawBody !== '') {
            $decoded = json_decode($rawBody, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $data = $decoded;
            }
        }

        if (empty($data)) {
            $data = $request->all();
        }

        if (empty($data)) {
            Log::warning('GoWA webhook received empty payload', ['ip' => $request->ip()]);
            return response()->json(['ok' => false, 'message' => 'empty payload'], 400);
        }

        $event = $data['event'] ?? null;
        $deviceId = $data['device_id'] ?? $data['deviceId'] ?? null;
        $isFromMe = false;

        if (isset($data['data']) && is_array($data['data'])) {
            $gowaData = $data['data'];
            
            $from = $gowaData['from'] ?? null;
            $senderName = $gowaData['pushName'] ?? 'Unknown';
            $chatId = $gowaData['from'] ?? null; 
            
            $isFromMe = $gowaData['fromMe'] ?? 
                        ($gowaData['key']['fromMe'] ?? 
                        ($gowaData['messageInfo']['key']['fromMe'] ?? 
                        ($gowaData['info']['key']['fromMe'] ?? false)));
            
            $body = null;
            if (isset($gowaData['message']) && is_array($gowaData['message'])) {
                $msgObj = $gowaData['message'];
                $body = $msgObj['conversation'] ?? ($msgObj['extendedTextMessage']['text'] ?? null);
            }
            
            $direction = $isFromMe ? 'outgoing' : 'incoming'; 
        } else {
            $payload = $data['payload'] ?? $data;
            
            $from = $payload['from'] ?? $payload['sender'] ?? null;
            $body = $payload['body'] ?? $payload['message'] ?? null;
            $senderName = $payload['sender_name'] ?? 'Unknown';
            $chatId = $payload['chat_id'] ?? $payload['chatId'] ?? $payload['chat'] ?? null;
            $direction = strtolower((string) ($payload['direction'] ?? $data['direction'] ?? 'incoming'));
            $isFromMe = ($direction === 'outgoing' || $direction === 'sent');
        }

        $fromNormalized = is_string($from) ? strtolower($from) : '';
        $chatNormalized = is_string($chatId) ? strtolower((string) $chatId) : '';

        $isOutgoing = ($direction === 'outgoing' || $direction === 'sent' || $isFromMe === true);

        $isGroupOrBroadcast = str_contains($chatNormalized, '@g.us') || 
                              str_contains($fromNormalized, '@g.us') || 
                              str_contains($chatNormalized, 'broadcast') || 
                              str_contains($fromNormalized, 'broadcast');

        $isParticipant = false;
        if (str_contains($fromNormalized, ':') && str_contains($chatNormalized, '@g.us')) {
            $isParticipant = true;
        }

        if ($isOutgoing || $isGroupOrBroadcast || $isParticipant) {
            Log::info('GoWA Webhook Ignored (Grup/Pesan Keluar Ditolak)', [
                'reason' => $isOutgoing ? 'Pesan Outgoing' : 'Pesan Grup/Broadcast',
                'chat_id' => $chatNormalized,
                'from' => $fromNormalized
            ]);
            
            return response()->json(['ok' => true, 'message' => 'ignored (only private incoming allowed)'], 200);
        }

        if (empty($body)) {
            return response()->json(['ok' => true, 'message' => 'ignored (empty text body)'], 200);
        }

        $cleanNumber = explode(':', $fromNormalized)[0];
        $cleanNumber = str_replace(['@s.whatsapp.net', '@lid'], '', $cleanNumber);

        try {
            $storedPayload = [
                'from' => $cleanNumber,
                'sender_name' => $senderName,
                'body' => $body,
                'is_incoming' => true,
                'sender_real_name' => $senderName,
                'raw_data' => $data 
            ];

            $record = WhatsappMessage::create([
                'event' => $event ?? 'message',
                'device_id' => $deviceId ?? 'gowa-server',
                'from' => $cleanNumber, 
                'body' => is_string($body) ? $body : (is_array($body) ? json_encode($body) : null),
                'payload' => $storedPayload, 
            ]);

            Log::info('GoWA Webhook Success Stored', ['id' => $record->id, 'from' => $cleanNumber, 'name' => $senderName]);

            return response()->json(['ok' => true, 'id' => $record->id], 201);
        } catch (\Throwable $e) {
            Log::error('Failed to store GoWA webhook payload', [
                'error' => $e->getMessage(),
                'line' => $e->getLine()
            ]);
            return response()->json(['ok' => false, 'message' => 'failed to store'], 500);
        }
    }
}