<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoWAClient
{
    public static function sendText(string $to, string $message): bool
    {
        $endpoint = config('services.gowa.endpoint');
        $token = config('services.gowa.token');

        if (empty($endpoint) || empty($to) || empty($message)) {
            return false;
        }

        $sendPath = '/send/message';
        $endpointUrl = rtrim($endpoint, '/');
        $postUrl = str_ends_with($endpointUrl, $sendPath)
            ? $endpointUrl
            : $endpointUrl . $sendPath;

        $username = config('services.gowa.username');
        $password = config('services.gowa.password');

        $numbers = array_filter(array_map('trim', explode(',', $to)));
        $allSuccess = true;

        foreach ($numbers as $number) {
            if (str_contains($number, '@')) {
                $phone = $number;
            } else {
                $raw = preg_replace('/[^0-9+]/', '', $number);
                if (str_starts_with($raw, '+')) {
                    $raw = substr($raw, 1);
                }
                if (str_starts_with($raw, '0')) {
                    $raw = '62' . substr($raw, 1);
                }
                $phone = $raw . '@s.whatsapp.net';
            }

            $payload = [
                'phone' => $phone,
                'message' => $message,
            ];

            try {
                $request = Http::acceptJson();

                if (! empty($token)) {
                    $request = $request->withToken($token);
                } elseif (! empty($username) && ! empty($password)) {
                    $request = $request->withBasicAuth($username, $password);
                }

                $response = $request->post($postUrl, $payload);

                if (! $response->successful()) {
                    Log::warning('GoWA request failed', [
                        'phone' => $phone,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                    $allSuccess = false;
                }
            } catch (\Throwable $e) {
                Log::error('GoWA request exception', [
                    'phone' => $phone,
                    'error' => $e->getMessage(),
                ]);
                $allSuccess = false;
            }
        }

        return $allSuccess;
    }
}
