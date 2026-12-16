<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WhatsappDevice;
use App\Models\WhatsappMessage;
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

        if ($event === 'message.incoming') {
            $body = trim((string) $request->input('body', ''));
            if ($body !== '') {
                $device = $sessionId !== ''
                    ? WhatsappDevice::where('session_id', $sessionId)->first()
                    : null;

                $ts = $request->input('timestamp');
                $receivedAt = is_numeric($ts) ? Carbon::createFromTimestamp((int) $ts) : now();

                WhatsappMessage::create([
                    'from' => (string) ($request->input('from') ?: $request->input('from_jid') ?: 'unknown'),
                    'body' => $body,
                    'payload' => [
                        'direction' => 'incoming',
                        'session_id' => $sessionId,
                        'device_name' => $device?->name,
                        'push_name' => $request->input('push_name'),
                        'from_jid' => $request->input('from_jid'),
                        'chat_jid' => $request->input('chat_jid'),
                        'message_id' => $request->input('message_id'),
                    ],
                    'received_at' => $receivedAt,
                ]);
            }

            return response()->json(['ok' => true]);
        }

        return response()->json(['ok' => true]);
    }
}
