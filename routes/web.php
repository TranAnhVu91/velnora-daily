<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| VELNORA DAILY Storefront
|--------------------------------------------------------------------------
| Giao diện storefront hiện tại (frontend prototype: hash routing,
| localStorage cho giỏ/wishlist/mã giảm, chưa có backend/API thật) được
| phục vụ qua Blade view "velnora". Ảnh tĩnh nằm trong public/assets.
| Khi triển khai backend Laravel/MySQL theo PRD, các route/API thật sẽ
| được bổ sung tại đây và routes/api.php.
*/

Route::get('/', function () {
    return view('velnora');
});

/*
|--------------------------------------------------------------------------
| VELNORA DAILY Admin (Giai đoạn 1 – Admin Foundation)
|--------------------------------------------------------------------------
| Blade riêng + JS hash routing nội bộ, gọi API /api/v1/admin/... bằng
| Sanctum token. Quyền truy cập kiểm tra ở backend (dashboard.view);
| trang này chỉ là vỏ giao diện, không chứa dữ liệu quản trị.
*/
Route::get('/admin', fn () => view('admin.app'))->name('admin.home');
Route::get('/admin/login', fn () => view('admin.app'))->name('admin.login');
