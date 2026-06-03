<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessWebhookJob;
use App\Models\WebhookNonce;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Redis;

class WebhookController extends Controller
{
    public function handle(Request $request, string $provider): Response
    {
        // 1. Verify HMAC signature
        $signature = $request->header('X-Webhook-Signature', '');
        $secret    = config('services.webhook_secret');
        $payload   = $request->getContent();
        $expected  = 'sha256=' . hash_hmac('sha256', $payload, $secret);

        if (! hash_equals($expected, $signature)) {
            return response()->json(['error' => 'Invalid signature.'], 401);
        }

        // 2. Replay protection — reject if nonce seen in last 24h
        $nonce = $request->header('X-Webhook-Nonce', '');
        if (! $nonce) {
            return response()->json(['error' => 'Missing nonce.'], 400);
        }

        $nonceKey = "webhook_nonce:{$nonce}";
        $alreadySeen = Redis::set($nonceKey, 1, 'EX', 86400, 'NX') === null;

        if ($alreadySeen) {
            return response()->json(['error' => 'Duplicate request.'], 409);
        }

        // 3. Push real work to queue — respond in < 2s
        ProcessWebhookJob::dispatch($provider, $request->all());

        return response()->json(['status' => 'accepted'], 200);
    }
}
