<?php

return [
    // Paystack: the secret key lives only in .env on the server, never in the website code.
    'paystack' => [
        'secret' => env('PAYSTACK_SECRET_KEY'),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
    ],

    // Where Paystack sends customers after paying (the public website).
    'public_site_url' => env('PUBLIC_SITE_URL', env('APP_URL', 'http://localhost')),

    // Unpaid orders are cancelled automatically after this many minutes.
    'order_expiry_minutes' => (int) env('ORDER_EXPIRY_MINUTES', 30),

    // A Branch Manager may not move a branch price by more than this percentage in one edit.
    // Bigger changes need the Super Admin. (Business rule chosen by Alex; the CEO can change it.)
    'manager_price_change_limit_percent' => (int) env('MANAGER_PRICE_CHANGE_LIMIT_PERCENT', 30),
];
