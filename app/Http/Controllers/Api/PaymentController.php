<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Exceptions\PaystackException;
use App\Http\Controllers\Controller;
use App\Services\PaymentProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /** Called by the website when Paystack sends the customer back. Confirms with Paystack, then returns a receipt. */
    public function verify(Request $request, PaymentProcessor $payments): JsonResponse
    {
        $reference = (string) $request->query('reference', $request->query('trxref', ''));
        if (! preg_match('/^[A-Za-z0-9_-]{6,60}$/', $reference)) {
            return response()->json(['ok' => false, 'status' => 'invalid', 'error' => 'Invalid reference.'], 422);
        }

        try {
            $order = $payments->confirm($reference);
        } catch (PaystackException) {
            return response()->json(['ok' => false, 'status' => 'pending', 'error' => 'We could not reach Paystack just now.'], 200);
        }

        if (! $order || $order->payment?->status !== PaymentStatus::Success) {
            return response()->json(['ok' => false, 'status' => $order?->payment?->status->value ?? 'unknown', 'error' => 'Payment not confirmed.'], 200);
        }

        $order->load(['items', 'branch']);

        return response()->json([
            'ok' => true,
            'reference' => $order->reference,
            'branch' => $order->branch->slug,
            'branchName' => $order->branch->short_name,
            'lines' => $order->items->map(fn ($i) => ['name' => $i->name.($i->size_label ? " ({$i->size_label})" : ''), 'qty' => $i->qty, 'price' => $i->unit_price_ngn])->all(),
            'delivery' => $order->delivery_fee_ngn,
            'customer' => [
                'name' => $order->customer_name, 'phone' => $order->customer_phone,
                'mode' => ucfirst($order->fulfilment->value), 'address' => $order->address, 'note' => $order->note,
            ],
        ]);
    }
}
