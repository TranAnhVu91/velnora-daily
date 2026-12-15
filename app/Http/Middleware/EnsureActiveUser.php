<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Chặn tài khoản bị khóa/vô hiệu hóa (status != active) dù token còn hạn. */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null && $user->status !== 'active') {
            return ApiResponse::error('Tài khoản đã bị khóa hoặc vô hiệu hóa.', 403);
        }

        return $next($request);
    }
}
