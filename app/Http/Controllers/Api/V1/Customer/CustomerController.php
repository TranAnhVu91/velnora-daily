<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Customer\ProfileUpdateRequest;
use App\Http\Resources\Api\V1\CustomerAddressResource;
use App\Http\Resources\Api\V1\CustomerOrderResource;
use App\Http\Resources\Api\V1\CustomerProfileResource;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\CustomerProfile;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Hồ sơ + tổng quan của chính khách đang đăng nhập (auth:sanctum + active). */
class CustomerController extends Controller
{
    /**
     * Tổng quan: profile, thống kê đơn, địa chỉ mặc định, đơn gần đây.
     * total_spent = tổng grand_total các đơn đã giao/hoàn thành
     * (order_status delivered|completed) — tiền đã thực nhận hàng.
     */
    public function overview(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles.permissions', 'profile']);
        $orders = $user->orders();

        $stats = [
            'orders_count' => (clone $orders)->count(),
            'processing_count' => (clone $orders)->whereIn('order_status', ['pending', 'confirmed', 'processing', 'shipping'])->count(),
            'delivered_count' => (clone $orders)->whereIn('order_status', ['delivered', 'completed'])->count(),
            'cancelled_count' => (clone $orders)->where('order_status', 'cancelled')->count(),
            'total_spent' => number_format(
                (float) (clone $orders)->whereIn('order_status', ['delivered', 'completed'])->sum('grand_total'),
                2, '.', ''
            ),
            'currency' => 'VND',
        ];

        $defaultAddress = $user->addresses()->where('is_default', true)->first()
            ?? $user->addresses()->latest('id')->first();

        $recentOrders = $user->orders()
            ->with(['paymentMethod', 'shippingMethod'])
            ->withCount('items')
            ->withSum('items', 'quantity')
            ->latest('id')->limit(5)->get()
            ->map(fn ($order) => (new CustomerOrderResource($order))->resolve($request))
            ->values()->all();

        return ApiResponse::success([
            'user' => (new UserResource($user))->resolve($request),
            'profile' => $user->profile
                ? (new CustomerProfileResource($user->profile))->resolve($request)
                : null,
            'stats' => $stats,
            'default_address' => $defaultAddress
                ? (new CustomerAddressResource($defaultAddress))->resolve($request) : null,
            'recent_orders' => $recentOrders,
        ], 'Lấy tổng quan tài khoản thành công.');
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles.permissions', 'profile']);

        return ApiResponse::success(
            (new UserResource($user))->resolve($request),
            'Lấy thông tin cá nhân thành công.'
        );
    }

    /** Cập nhật name/phone (users) + first/last/dob/gender/avatar (profile). Email không đổi ở module này. */
    public function updateProfile(ProfileUpdateRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($user, $data) {
            $userData = array_intersect_key($data, array_flip(['name', 'phone']));
            if ($userData !== []) {
                // Đổi phone thì trạng thái xác minh phone cũ không còn đúng.
                if (array_key_exists('phone', $userData) && $userData['phone'] !== $user->phone) {
                    $user->forceFill(['phone_verified_at' => null]);
                }
                $user->fill($userData)->save();
            }

            $profileData = array_intersect_key($data, array_flip([
                'first_name', 'last_name', 'date_of_birth', 'gender', 'avatar_path',
            ]));
            if ($profileData !== [] || ! $user->profile()->exists()) {
                CustomerProfile::updateOrCreate(['user_id' => $user->id], $profileData);
            }
        });

        return ApiResponse::success(
            (new UserResource($user->fresh()->load(['roles.permissions', 'profile'])))->resolve($request),
            'Đã cập nhật thông tin cá nhân.'
        );
    }
}
