<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class SsoRedirectController
{
    public function redirectToOps(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $opsUrl = config('app.ops_gmdp_url') ?: env('OPS_GMDP_URL');
        if (! $opsUrl) {
            abort(500, 'OPS URL not configured');
        }

        if (! preg_match('/^https?:\/\//', $opsUrl)) {
            abort(500, 'OPS URL must be an absolute URL (include https://).');
        }

        $payload = [
            'email' => $user->email,
            'name' => $user->name ?? null,
            'id' => $user->getKey(),
            'iat' => time(),
            'nonce' => Str::uuid()->toString(),
        ];

        $secret = env('OPS_SSO_SECRET');
        if (! $secret) {
            abort(500, 'SSO secret not configured');
        }

        $payloadJson = json_encode($payload);
        $signature = hash_hmac('sha256', $payloadJson, $secret);

        $token = base64_encode($payloadJson);

        $query = http_build_query([
            'token' => $token,
            'sig' => $signature,
        ]);

        $redirect = rtrim($opsUrl, '/') . '/sso/login?' . $query;

        return redirect()->away($redirect);
    }

    public function formPost(Request $request)
    {
        $user = $request->user();
        if (! $user) abort(403);

        $opsUrl = config('app.ops_gmdp_url') ?: env('OPS_GMDP_URL');
        if (! $opsUrl) abort(500, 'OPS URL not configured');
        if (! preg_match('/^https?:\/\//', $opsUrl)) abort(500, 'OPS URL must be absolute (include https://)');

        $secret = env('OPS_SSO_SECRET');
        if (! $secret) abort(500);

        $payload = [
            'email' => $user->email,
            'name' => $user->name ?? null,
            'id' => $user->getKey(),
            'iat' => time(),
            'nonce' => Str::uuid()->toString(),
        ];
        $payloadJson = json_encode($payload);
        $signature = hash_hmac('sha256', $payloadJson, $secret);

        return view('sso.post-form', [
            'opsUrl' => rtrim($opsUrl, '/') . '/sso/login',
            'payload' => base64_encode($payloadJson),
            'signature' => $signature,
        ]);
    }
}
