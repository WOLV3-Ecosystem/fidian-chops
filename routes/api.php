<?php

use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PaystackWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/menu/{branch:slug}', [MenuController::class, 'show'])->middleware('throttle:60,1');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1');
Route::get('/verify', [PaymentController::class, 'verify'])->middleware('throttle:30,1');
Route::post('/webhook', [PaystackWebhookController::class, 'handle']);   // no CSRF (API); protected by Paystack's signature
