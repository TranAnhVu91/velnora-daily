<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\AuditsAdminActions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpdateAdminProfileRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\CustomerProfile;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Hồ sơ cá nhân nhân sự (Giai đoạn 8): sửa tên/số điện thoại, tải avatar.
 * Đổi mật khẩu dùng lại POST /api/v1/auth/change-password hiện có
 * (thu hồi mọi phiên khác), không tạo cơ chế thứ hai.
 */
class AdminProfileController extends Controller
{
    use AuditsAdminActions;

    public function update(UpdateAdminProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $old = ['name' => $user->name, 'phone' => $user->phone];

        $fill = [];
        foreach (['name', 'phone'] as $field) {
            if (array_key_exists($field, $data)) {
                $fill[$field] = $data[$field];
            }
        }
        if (array_key_exists('phone', $fill) && $fill['phone'] !== $user->phone) {
            $fill['phone_verified_at'] = null;
        }
        if ($fill) {
            $user->forceFill($fill)->save();
        }

        $this->audit($request, 'admin.profile_updated', $user, $old, [
            'name' => $user->name, 'phone' => $user->phone,
        ]);

        return ApiResponse::success(
            (new UserResource($user->load(['roles.permissions', 'profile'])))->resolve($request),
            'Đã cập nhật hồ sơ cá nhân.'
        );
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], ['avatar.image' => 'Tệp tải lên phải là hình ảnh JPG, PNG hoặc WebP.']);

        $user = $request->user();
        $file = $request->file('avatar');
        $ext = strtolower($file->extension() ?: 'jpg');
        $path = $file->storeAs('avatars/'.now()->format('Y/m'), Str::uuid().'.'.$ext, 'public');

        $profile = CustomerProfile::firstOrCreate(['user_id' => $user->id]);
        $oldPath = $profile->avatar_path;
        $profile->forceFill(['avatar_path' => '/storage/'.$path])->save();
        if ($oldPath && str_starts_with($oldPath, '/storage/avatars/')) {
            Storage::disk('public')->delete(Str::after($oldPath, '/storage/'));
        }

        $this->audit($request, 'admin.avatar_updated', $user, null, ['avatar_path' => $profile->avatar_path]);

        return ApiResponse::success(
            (new UserResource($user->load(['roles.permissions', 'profile'])))->resolve($request),
            'Đã cập nhật ảnh đại diện.'
        );
    }
}
