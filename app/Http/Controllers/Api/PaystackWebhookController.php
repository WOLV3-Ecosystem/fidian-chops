<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PaystackException;
use App\Http\Controllers\Controller;
use App\Models\WebhookEvent;
use App\Services\PaymentProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaystackWebhookController extends Controller
{
    public function handle(Request $request, PaymentProcessor $payments): JsonResponse
    {
        $secret = config('fidian.paystack.secret');
        if (! $secret) {
            return response()->json(['error' => 'Not configured.'], 503);
        }

        $raw = $request->getContent();
        $expected = hash_hmac('sha512', $raw, $secret);
        if (! hash_equals($expected, (string) $request->header('x-paystack-signature'))) {
            return response()->json(['error' => 'Invalid signature.'], 401);   // verify the source BEFORE touching any record
        }

        $payload = json_decode($raw, true);
        $hash = hash('sha256', $raw);
        if (WebhookEvent::where('body_hash', $hash)->whereNotNull('processed_at')->exists()) {
            return response()->json(['received' => true, 'duplicate' => true]);
        }

        if (($payload['event'] ?? null) === 'charge.success' && ! empty($payload['data']['reference'])) {
            try {
                $payments->confirm((string) $payload['data']['reference']);   // re-verified with Paystack, never trusted from the body
            } catch (PaystackException) {
                return response()->json(['error' => 'Try again.'], 500);      // Paystack retries later
            }
        }

        WebhookEvent::updateOrCreate(['body_hash' => $hash], ['provider' => 'paystack', 'event' => $payload['event'] ?? null, 'processed_at' => now()]);

        return response()->json(['received' => true]);
    }
}
