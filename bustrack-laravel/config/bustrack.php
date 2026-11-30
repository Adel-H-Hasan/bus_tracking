<?php

return [
    'price_min_fils' => (int) env('PRICE_MIN_FILS', 1000),
    'price_max_fils' => (int) env('PRICE_MAX_FILS', 250000),
    'payment_driver' => env('PAYMENT_DRIVER', 'sandbox'),
    'stripe_key' => env('STRIPE_SECRET'),
    'stripe_webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    'ai_url' => env('OLLAMA_URL', 'http://127.0.0.1:11434'),
    'ai_model' => env('OLLAMA_MODEL', 'qwen3.5:4b'),
];
