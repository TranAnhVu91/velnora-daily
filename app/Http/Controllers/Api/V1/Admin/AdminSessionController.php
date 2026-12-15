<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Phiên đăng nhập Admin (Giai đoạn 1 – Admin Foundation).
 *
 * - Dùng chung hệ thống tài khoản/Sanctum hiện có, không tạo auth thứ hai.
 * - Chỉ tài khoản active có permission dashboard.view mới được cấp token
 *   admin; customer nhập đúng mật khẩu vẫn bị 403 và KHÔNG được cấp token.
 * - Quyền luôn đọc từ DB (roles/permissions), không tin role/permission
 *   frontend gửi lên. Đăng nhập/đăng xuất ghi audit activity_logs,
 *   không ghi mật khẩu/token.
 */
class AdminSessionController extends Controller
{
    /** Đăng nhập Admin bằng email hoặc số điện thoại + mật khẩu. */
    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $login = $data['login'];
        $user = str_contains($login, '@')
            ? User::where('email', $login)->first()
            : User::where('phone', $login)->first();

        // Thông điệp chung, không tiết lộ tài khoản có tồn tại hay không.
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return ApiResponse::error('Email/số điện thoại hoặc mật khẩu không đúng.', 401);
        }
        if ($user->status !== 'active') {
            return ApiResponse::error('Tài khoản đã bị khóa hoặc vô hiệu hóa.', 403);
        }
        if (! $user->hasPermissionTo('dashboard.view')) {
            $this->audit($request, $user, 'admin.login_denied');

            return ApiResponse::error('Tài khoản không có quyền truy cập khu vực quản trị.', 403);
        }

        $days = ! empty($data['remember']) ? AuthController::REMEMBER_TOKEN_DAYS : AuthController::TOKEN_DAYS;
        $expiresAt = now()->addDays($days);
        $token = $user->createToken('admin', ['*'], $expiresAt);
        $this->audit($request, $user, 'admin.login');

        return ApiResponse::success([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => $this->userPayload($request, $user),
        ], 'Đăng nhập quản trị thành công.');
    }

    /** Thông tin phiên admin hiện tại (middleware admin.access đã kiểm tra quyền). */
    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->userPayload($request, $request->user()),
            'Lấy thông tin phiên quản trị thành công.'
        );
    }

    /** Đăng xuất Admin: thu hồi token đang dùng + audit. */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->hasPermissionTo('dashboard.view')) {
            $this->audit($request, $user, 'admin.logout');
        }
        $user->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Đã đăng xuất khỏi khu vực quản trị.');
    }

    private function userPayload(Request $request, User $user): array
    {
        return (new UserResource($user->load(['roles.permissions', 'profile'])))->resolve($request);
    }

    private function audit(Request $request, User $user, string $action): void
    {
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);
    }
}
