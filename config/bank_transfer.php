<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Chuyển khoản ngân hàng (VietQR)
    |--------------------------------------------------------------------------
    |
    | Thông tin tài khoản nhận tiền chính thức của shop, hiển thị công khai
    | cho khách ở checkout và trang xác nhận đơn. Đây không phải secret.
    | Đổi qua .env khi shop thay tài khoản; mặc định là tài khoản VPBank
    | người dùng đã cung cấp ngày 14/12/2026 để bản local chạy ngay.
    |
    */

    'enabled' => env('BANK_TRANSFER_ENABLED', true),
    'bank_name' => env('BANK_TRANSFER_BANK_NAME', 'VPBank'),
    // BIN VietQR/NAPAS của VPBank.
    'bank_bin' => env('BANK_TRANSFER_BANK_BIN', '970432'),
    'account_holder' => env('BANK_TRANSFER_ACCOUNT_HOLDER', 'TRẦN ANH VŨ'),
    'account_number' => env('BANK_TRANSFER_ACCOUNT_NUMBER', '0888652645'),
    // Ảnh QR tĩnh của shop (fallback/hiển thị trước khi đặt hàng).
    'qr_image' => env('BANK_TRANSFER_QR_IMAGE', '/assets/bank-qr-vpbank.jpg'),
    // Nội dung chuyển khoản: tiền tố + mã đơn, ví dụ "VELNORA VDN-20261214-ABC123".
    'content_prefix' => env('BANK_TRANSFER_CONTENT_PREFIX', 'VELNORA'),
];
