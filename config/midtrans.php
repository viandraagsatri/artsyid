<?php

return [
    'server_key' => (string) env('MIDTRANS_SERVER_KEY', ''),
    'client_key' => (string) env('MIDTRANS_CLIENT_KEY', ''),
    'merchant_id' => (string) env('MIDTRANS_MERCHANT_ID', ''),
    'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
    'is_sanitized' => filter_var(env('MIDTRANS_IS_SANITIZED', true), FILTER_VALIDATE_BOOLEAN),
    'is_3ds' => filter_var(env('MIDTRANS_IS_3DS', true), FILTER_VALIDATE_BOOLEAN),
];
