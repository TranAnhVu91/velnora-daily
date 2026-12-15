<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Tải ảnh danh mục/thương hiệu/bộ sưu tập (lưu storage thật, tên UUID). */
class CatalogImageController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user->hasPermissionTo('categories.manage')
            || $user->hasPermissionTo('brands.manage')
            || $user->hasPermissionTo('collections.manage'),
            403, 'Bạn không có quyền tải ảnh catalog.'
        );
        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], ['image.image' => 'Tệp tải lên phải là hình ảnh JPG, PNG hoặc WebP.']);

        $file = $request->file('image');
        $ext = strtolower($file->extension() ?: 'jpg');
        $path = $file->storeAs('catalog/'.now()->format('Y/m'), Str::uuid().'.'.$ext, 'public');

        return ApiResponse::success([
            'image_path' => '/storage/'.$path,
            'image_url' => url('/storage/'.$path),
        ], 'Tải ảnh catalog thành công.', 201);
    }
}
