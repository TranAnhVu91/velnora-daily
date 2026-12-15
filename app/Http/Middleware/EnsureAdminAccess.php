<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cổng vào khu vực quản trị: tài khoản phải có permission dashboard.view
 * (kiểm tra ở backend từ roles/permissions trong DB, không tin frontend).
 * Customer và nhân viên thiếu quyền đều bị chặn 403 tại API.
 */
class EnsureAdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasPermissionTo('dashboard.view')) {
            return ApiResponse::error('Tài khoản không có quyền truy cập khu vực quản trị.', 403);
        }

        return $next($request);
    }
}
