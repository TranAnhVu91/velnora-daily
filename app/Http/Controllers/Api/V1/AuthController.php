<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ChangePasswordRequest;
use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Requests\Api\V1\Auth\ResetPasswordRequest;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\CustomerProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\Api\CartService;
use App\Services\Api\WishlistService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Authentication bằng Sanctum personal access token (Bearer).
 * Token mặc định 7 ngày; remember=true -> 30 ngày (expires_at từng token,
 * trần config sanctum.expiration = 30 ngày). Không log token/mật khẩu.
 * Chính sách hiện tại: chưa bắt buộc xác minh email để mua hàng —
 * email_verified_at để null sau đăng ký, có thể xác minh sau.
 */
class AuthController extends Controller
{
    public const TOKEN_DAYS = 7;

    public const REMEMBER_TOKEN_DAYS = 30;

    public function __construct(private readonly CartService $carts, private readonly WishlistService $wishlists) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'status' => 'active',
            ]);

            // Role khách hàng chính xác trong seeder: "Customer" (guard web).
            $role = Role::firstOrCreate(
                ['name' => 'Customer', 'guard_name' => 'web'],
                ['description' => 'Customer']
            );
            $user->roles()->syncWithoutDetaching([$role->id]);

            // Tách họ/tên theo quy ước Việt Nam (như CustomerSeeder):
            // từ đầu = họ (last_name), phần còn lại = tên đệm + tên (first_name).
            $parts = explode(' ', $data['name']);
            CustomerProfile::create([
                'user_id' => $user->id,
                'last_name' => count($parts) > 1 ? $parts[0] : null,
                'first_name' => count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : $parts[0],
                'preferences' => ['locale' => 'vi', 'currency' => 'VND'],
            ]);

            return $user;
        });

        return $this->tokenResponse($request, $user, $data, 'Đăng ký tài khoản thành công.', 201);
    }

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

        return $this->tokenResponse($request, $user, $data, 'Đăng nhập thành công.', 200);
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(
            (new UserResource($request->user()->load(['roles.permissions', 'profile'])))->resolve($request),
            'Lấy thông tin tài khoản thành công.'
        );
    }

    /** Đăng xuất thiết bị hiện tại (thu hồi token đang dùng). */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Đã đăng xuất.');
    }

    /** Thu hồi toàn bộ token của chính mình (mọi thiết bị). */
    public function revokeAll(Request $request): JsonResponse
    {
        $count = $request->user()->tokens()->delete();

        return ApiResponse::success(['revoked_tokens' => $count], 'Đã thu hồi toàn bộ phiên đăng nhập.');
    }

    /** Thu hồi một token của chính mình; token của người khác => 404 (chống IDOR). */
    public function revokeToken(Request $request, int $token): JsonResponse
    {
        $record = $request->user()->tokens()->whereKey($token)->firstOrFail();
        $record->delete();

        return ApiResponse::success(null, 'Đã thu hồi phiên đăng nhập.');
    }

    /** Đổi mật khẩu: thu hồi mọi token KHÁC, giữ token hiện tại. */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            return ApiResponse::error('Dữ liệu không hợp lệ.', 422, [
                'current_password' => ['Mật khẩu hiện tại không đúng.'],
            ]);
        }

        DB::transaction(function () use ($user, $data, $request) {
            $user->forceFill([
                'password' => Hash::make($data['new_password']),
                'remember_token' => Str::random(60),
            ])->save();

            $currentId = $request->user()->currentAccessToken()?->id;
            $user->tokens()
                ->when($currentId, fn ($q) => $q->whereKeyNot($currentId))
                ->delete();
        });

        return ApiResponse::success(null, 'Đã đổi mật khẩu. Các phiên đăng nhập khác đã bị đăng xuất.');
    }

    /**
     * Quên mật khẩu qua Password broker (token hết hạn theo
     * config/auth.php passwords.users.expire, mặc định 60 phút).
     * Luôn trả 200 thông điệp chung để chống liệt kê email; không lộ token.
     * Chỉ gửi email khi tài khoản tồn tại + active; broker tự throttle
     * 60 giây/email. Dev MAIL_MAILER=log: email ghi vào log, không gửi thật.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = $request->validated()['email'];
        $user = User::where('email', $email)->first();
        if ($user && $user->status === 'active') {
            // Kết quả broker (sent/throttled) cố ý không tiết lộ ra ngoài.
            Password::sendResetLink(['email' => $email]);
        }

        return ApiResponse::success(
            null,
            'Nếu email này đã đăng ký tài khoản, chúng tôi đã gửi liên kết đặt lại mật khẩu tới email đó. Vui lòng kiểm tra hộp thư (kể cả mục thư rác).'
        );
    }

    /** Đặt lại mật khẩu bằng token trong email; xong thu hồi mọi token. */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();

        $status = Password::reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'],
                'token' => $data['token'],
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
                // Mọi phiên cũ bị đăng xuất sau khi đặt lại mật khẩu.
                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            // Token sai/hết hạn/đã dùng/email không khớp: một thông điệp chung.
            return ApiResponse::error('Dữ liệu không hợp lệ.', 422, [
                'token' => ['Liên kết đặt lại mật khẩu không hợp lệ, đã hết hạn hoặc đã được sử dụng. Vui lòng yêu cầu liên kết mới.'],
            ]);
        }

        return ApiResponse::success(null, 'Đã đặt lại mật khẩu. Vui lòng đăng nhập bằng mật khẩu mới.');
    }

    /** Cấp token + gộp giỏ/wishlist guest (nếu có) + response chuẩn cho register/login. */
    private function tokenResponse(Request $request, User $user, array $data, string $message, int $status): JsonResponse
    {
        $days = ! empty($data['remember']) ? self::REMEMBER_TOKEN_DAYS : self::TOKEN_DAYS;
        $expiresAt = now()->addDays($days);
        $token = $user->createToken($data['device_name'] ?? 'storefront', ['*'], $expiresAt);

        $cart = null;
        $wishlist = null;
        if (! empty($data['guest_token'])) {
            $merged = $this->carts->mergeGuestCart($user, $data['guest_token']);
            $cart = $this->carts->present($merged['cart']);
            $cart['merge'] = ['merged_lines' => $merged['merged_lines'], 'capped' => $merged['capped']];
            // Gộp luôn wishlist guest (cùng guest token) vào tài khoản, không trùng.
            $mergedWishlist = $this->wishlists->mergeGuestWishlist($user, $data['guest_token']);
            $wishlist = $this->wishlists->present($mergedWishlist['wishlist']);
            $wishlist['merge'] = ['merged_items' => $mergedWishlist['merged_items']];
        }

        return ApiResponse::success([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => (new UserResource($user->load(['roles.permissions', 'profile'])))->resolve($request),
            'cart' => $cart,
            'wishlist' => $wishlist,
        ], $message, $status);
    }
}
