<?php

namespace App\Services;

use App\Exceptions\PaystackException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** Thin wrapper around Paystack's HTTP API. The secret key never leaves the server. */
class PaystackClient
{
    private function http(): PendingRequest
    {
        $secret = config('fidian.paystack.secret');
        if (! $secret) {
            throw new PaystackException('Paystack is not configured.');
        }

        return Http::withToken($secret)->acceptJson()->timeout(20)->baseUrl(config('fidian.paystack.base_url'));
    }

    /** @return array{authorization_url:string, reference:string} */
    public function initialize(string $email, int $amountKobo, string $reference, string $callbackUrl, array $metadata = []): array
    {
        $r = $this->http()->post('/transaction/initialize', [
            'email' => $email, 'amount' => $amountKobo, 'currency' => 'NGN', 'reference' => $reference,
            'callback_url' => $callbackUrl, 'metadata' => $metadata,
            'channels' => ['card', 'bank', 'ussd', 'bank_transfer', 'qr', 'mobile_money'],
        ]);
        if (! $r->successful() || ! $r->json('status') || ! $r->json('data.authorization_url')) {
            throw new PaystackException('Could not start the payment.');
        }

        return $r->json('data');
    }

    /** @return array<string,mixed> Paystack's transaction record */
    public function verify(string $reference): array
    {
        $r = $this->http()->get('/transaction/verify/'.rawurlencode($reference));
        if (! $r->successful() || ! $r->json('status') || ! is_array($r->json('data'))) {
            throw new PaystackException('Could not verify the payment.');
        }

        return $r->json('data');
    }

    /** @return array<string,mixed> */
    public function refund(string $reference, int $amountKobo): array
    {
        $r = $this->http()->post('/refund', ['transaction' => $reference, 'amount' => $amountKobo]);
        if (! $r->successful() || ! $r->json('status')) {
            throw new PaystackException('Paystack refused the refund.');
        }

        return $r->json('data') ?? [];
    }
}
