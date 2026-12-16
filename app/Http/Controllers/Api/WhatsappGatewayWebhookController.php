<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WhatsappDevice;
use App\Models\WhatsappMessage;
use App\Services\WhatsappGatewayService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsappGatewayWebhookController extends Controller
{
    public function receive(Request $request): JsonResponse
    {
        $secret = (string) config('services.wa_gateway.secret', '');
        if ($secret !== '' && $request->header('X-Gateway-Secret') !== $secret) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }

        $event = (string) $request->input('event', '');
        $sessionId = (string) $request->input('session_id', '');

        if ($event === 'device.status' && $sessionId !== '') {
            $device = WhatsappDevice::where('session_id', $sessionId)->first();
            if ($device) {
                $status = (string) $request->input('status', 'disconnected');
                $device->status = $status;
                if ($status === 'connected') {
                    $device->phone = $request->input('phone') ?: $device->phone;
                    $device->jid = $request->input('jid') ?: $device->jid;
                    $device->push_name = $request->input('push_name') ?: $device->push_name;
                    $device->last_connected_at = now();
                } elseif ($status === 'disconnected') {
                    $device->phone = null;
                    $device->jid = null;
                }
                $device->save();
            }

            return response()->json(['ok' => true]);
        }

        if ($event === 'message.outgoing') {
            $body = trim((string) $request->input('body', ''));
            if ($body !== '') {
                $messageId = $request->input('message_id');
                if ($messageId && WhatsappMessage::where('payload->message_id', $messageId)->exists()) {
                    return response()->json(['ok' => true, 'duplicate' => true]);
                }

                $device = $sessionId !== ''
                    ? WhatsappDevice::where('session_id', $sessionId)->first()
                    : null;

                $ts = $request->input('timestamp');
                $sentAt = is_numeric($ts) ? Carbon::createFromTimestamp((int) $ts) : now();
                $greetingType = WhatsappGatewayService::detectGreeting($body);

                WhatsappMessage::create([
                    'event' => 'message.outgoing',
                    'device_id' => $sessionId !== '' ? $sessionId : null,
                    'from' => (string) ($request->input('to') ?: $request->input('chat_jid') ?: 'unknown'),
                    'body' => $body,
                    'payload' => [
                        'direction' => 'outgoing',
                        'source' => 'device',
                        'status' => 'sent',
                        'greeting_type' => $greetingType,
                        'session_id' => $sessionId,
                        'device_name' => $device?->name,
                        'device_phone' => $request->input('device_phone') ?: $device?->phone,
                        'chat_jid' => $request->input('chat_jid'),
                        'chat_name' => $request->input('chat_name'),
                        'contact_name' => $request->input('contact_name'),
                        'group_name' => $request->input('group_name'),
                        'is_group' => (bool) $request->input('is_group', false),
                        'message_id' => $messageId,
                        'sent_by' => $device ? ($device->name . ' (HP/WA)') : 'Device HP/WA',
                    ],
                    'received_at' => $sentAt,
                ]);
            }

            return response()->json(['ok' => true]);
        }

        if ($event === 'message.incoming') {
            $body = trim((string) $request->input('body', ''));
            if ($body !== '') {
                $messageId = $request->input('message_id');
                if ($messageId && WhatsappMessage::where('payload->message_id', $messageId)->exists()) {
                    return response()->json(['ok' => true, 'duplicate' => true]);
                }

                $device = $sessionId !== ''
                    ? WhatsappDevice::where('session_id', $sessionId)->first()
                    : null;

                $ts = $request->input('timestamp');
                $receivedAt = is_numeric($ts) ? Carbon::createFromTimestamp((int) $ts) : now();
                $greetingType = WhatsappGatewayService::detectGreeting($body);

                WhatsappMessage::create([
                    'event' => 'message.incoming',
                    'device_id' => $sessionId !== '' ? $sessionId : null,
                    'from' => (string) ($request->input('from') ?: $request->input('from_jid') ?: 'unknown'),
                    'body' => $body,
                    'payload' => [
                        'direction' => 'incoming',
                        'source' => 'device',
                        'greeting_type' => $greetingType,
                        'session_id' => $sessionId,
                        'device_name' => $device?->name,
                        'push_name' => $request->input('push_name'),
                        'from_jid' => $request->input('from_jid'),
                        'chat_jid' => $request->input('chat_jid'),
                        'chat_name' => $request->input('chat_name'),
                        'contact_name' => $request->input('contact_name'),
                        'group_name' => $request->input('group_name'),
                        'is_group' => (bool) $request->input('is_group', false),
                        'message_id' => $messageId,
                    ],
                    'received_at' => $receivedAt,
                ]);
            }

            return response()->json(['ok' => true]);
        }

        return response()->json(['ok' => true]);
    }
}
