<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // API chung: 120 request/phút theo user (đã đăng nhập) hoặc IP (guest).
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));

        // Đăng nhập: 5 lần/phút theo định danh (email/phone) + IP.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(strtolower((string) ($request->input('login') ?: $request->input('email'))).'|'.$request->ip()));

        // Đăng ký: 5 lần/phút theo IP (chống tạo tài khoản hàng loạt).
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip()));

        // Quên/đặt lại mật khẩu: 5 lần/phút theo email + IP.
        RateLimiter::for('forgot-password', fn (Request $request) => Limit::perMinute(5)
            ->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('reset-password', fn (Request $request) => Limit::perMinute(5)
            ->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        // Đặt hàng: 10 lần/phút theo user/guest token/IP (chống spam tạo đơn).
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)
            ->by($request->user('sanctum')?->id ?: ($request->header('X-Guest-Token') ? hash('sha256', $request->header('X-Guest-Token')) : $request->ip())));

        // Viết/sửa đánh giá: 5 lần/phút theo user (chống spam).
        RateLimiter::for('review', fn (Request $request) => Limit::perMinute(5)
            ->by($request->user('sanctum')?->id ?: $request->ip()));

        // Đánh dấu hữu ích: 30 lần/phút theo user.
        RateLimiter::for('review-helpful', fn (Request $request) => Limit::perMinute(30)
            ->by($request->user('sanctum')?->id ?: $request->ip()));

        // Tra cứu/hủy đơn guest: 10 lần/phút theo IP + mã đơn (chống dò mã).
        RateLimiter::for('order-lookup', fn (Request $request) => Limit::perMinute(10)
            ->by($request->ip().'|'.strtoupper((string) ($request->input('order_number') ?: $request->route('orderNumber')))));
    }
}
