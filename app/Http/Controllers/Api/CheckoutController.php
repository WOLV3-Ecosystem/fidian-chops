<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Branch;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function store(CheckoutRequest $request, CheckoutService $checkout): JsonResponse
    {
        $data = $request->validated();
        $branch = Branch::where('slug', $data['branch'])->firstOrFail();

        try {
            $result = $checkout->start($branch, $data['customer'], $data['items']);
        } catch (OrderException $e) {
            return response()->json(['error' => $e->getMessage()], $e->httpStatus);
        }

        return response()->json([
            'url' => $result['url'],
            'reference' => $result['order']->reference,
            'total' => $result['order']->total_ngn,
        ]);
    }
}
