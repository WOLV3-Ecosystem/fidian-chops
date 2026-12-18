<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    /** Public menu for one branch: only what the branch lists, with live sold-out state and prices. */
    public function show(Branch $branch): JsonResponse
    {
        $categories = Category::query()->orderBy('sort')->with(['items' => fn ($q) => $q->where('is_active', true)->orderBy('sort')->with('sizes')])->get();
        $entries = $branch->menuItems()->where('is_listed', true)->get()->keyBy('menu_item_id');

        return response()->json([
            'branch' => ['slug' => $branch->slug, 'name' => $branch->short_name, 'accepts_orders' => $branch->accepts_orders, 'is_open' => $branch->is_open, 'delivery_fee' => $branch->delivery_fee_ngn, 'hours' => $branch->opening_hours['text'] ?? null],
            'categories' => $categories->map(fn ($c) => [
                'id' => $c->slug, 'title' => $c->title,
                'items' => $c->items->filter(fn ($i) => $entries->has($i->id))->values()->map(function ($i) use ($entries) {
                    $e = $entries[$i->id];
                    $sizes = $i->sizes->map(fn ($s) => ['label' => $s->label, 'price' => $s->price_ngn])->all();

                    return [
                        'name' => $i->name,
                        'price' => $e->price_override_ngn ?? $i->base_price_ngn,
                        'sizes' => $sizes,
                        'payable_online' => $sizes !== [] || $i->range_max_ngn === null,
                        'available' => $e->is_available,
                    ];
                })->all(),
            ])->all(),
        ]);
    }
}
