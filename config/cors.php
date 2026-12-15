<?php

/*
|--------------------------------------------------------------------------
| Cross-Origin Resource Sharing (CORS)
|--------------------------------------------------------------------------
| BUG-QA6-001: không còn Access-Control-Allow-Origin: * mặc định.
| Storefront/Admin cùng origin không cần CORS. Khi tách domain frontend,
| khai báo origin chính thức qua biến môi trường, ví dụ:
|   CORS_ALLOWED_ORIGINS=https://velnora.example,https://www.velnora.example
| Production BẮT BUỘC đặt biến này theo domain thật; mặc định dưới đây chỉ
| gồm origin local phục vụ phát triển. Token gửi qua Authorization header
| (không cookie) nên supports_credentials=false.
*/

$origins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
)));

return [
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => $origins !== [] ? $origins : [
        'http://localhost:8000',
        'http://127.0.0.1:8000',
        'http://localhost:5173',
        'http://127.0.0.1:5173',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With', 'X-Guest-Token', 'Idempotency-Key'],

    'exposed_headers' => [],

    'max_age' => 86400,

    'supports_credentials' => false,
];
