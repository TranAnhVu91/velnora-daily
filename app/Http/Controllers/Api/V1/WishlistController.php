<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Wishlist\AddWishlistItemRequest;
use App\Http\Requests\Api\V1\Wishlist\CheckWishlistRequest;
use App\Http\Requests\Api\V1\Wishlist\MergeWishlistRequest;
use App\Models\Wishlist;
use App\Services\Api\WishlistService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Danh sách yêu thích guest (header X-Guest-Token dùng chung với Cart,
 * server cấp) và customer (Bearer Sanctum). Mọi thao tác chỉ chạm wishlist
 * của chính chủ token/tài khoản — sản phẩm trong wishlist người khác không
 * xóa/đọc được (chống IDOR). Giá/tồn/trạng thái do server tính tươi.
 */
class WishlistController extends Controller
{
    public function __construct(private readonly WishlistService $wishlists) {}

    public function show(Request $request): JsonResponse
    {
        [$wishlist, $newToken] = $this->resolve($request);

        return ApiResponse::success($this->wishlists->present($wishlist, $newToken), 'Lấy danh sách yêu thích thành công.');
    }

    public function addItem(AddWishlistItemRequest $request): JsonResponse
    {
        [$wishlist, $newToken] = $this->resolve($request);
        $data = $request->validated();
        $wishlist = $this->wishlists->addItem(
            $wishlist,
            (int) $data['product_id'],
            isset($data['product_variant_id']) ? (int) $data['product_variant_id'] : null,
        );

        return ApiResponse::success($this->wishlists->present($wishlist, $newToken), 'Đã thêm vào danh sách yêu thích.');
    }

    public function removeItem(Request $request, int $product): JsonResponse
    {
        [$wishlist, $newToken] = $this->resolve($request);
        $wishlist = $this->wishlists->removeItem($wishlist, $product);

        return ApiResponse::success($this->wishlists->present($wishlist, $newToken), 'Đã xoá khỏi danh sách yêu thích.');
    }

    public function clear(Request $request): JsonResponse
    {
        [$wishlist, $newToken] = $this->resolve($request);
        $wishlist = $this->wishlists->clear($wishlist);

        return ApiResponse::success($this->wishlists->present($wishlist, $newToken), 'Đã xoá toàn bộ danh sách yêu thích.');
    }

    /** Kiểm tra trạng thái tim cho nhiều sản phẩm cùng lúc. */
    public function check(CheckWishlistRequest $request): JsonResponse
    {
        [$wishlist, $newToken] = $this->resolve($request);
        $ids = array_map('intval', $request->validated()['product_ids'] ?? []);
        $data = [
            'wishlist_product_ids' => $this->wishlists->checkProducts($wishlist, $ids),
        ];
        if ($newToken) {
            $data['guest_token'] = $newToken;
        }

        return ApiResponse::success($data, 'Kiểm tra danh sách yêu thích thành công.');
    }

    /** Gộp wishlist guest vào customer (route yêu cầu auth:sanctum). */
    public function merge(MergeWishlistRequest $request): JsonResponse
    {
        $guestToken = $request->validated()['guest_token'] ?? $request->header('X-Guest-Token');
        $result = $this->wishlists->mergeGuestWishlist($request->user(), $guestToken);
        $data = $this->wishlists->present($result['wishlist']);
        $data['merge'] = ['merged_items' => $result['merged_items']];

        return ApiResponse::success($data, 'Đã gộp danh sách yêu thích vào tài khoản của bạn.');
    }

    /** @return array{0: Wishlist, 1: ?string} */
    private function resolve(Request $request): array
    {
        $user = $request->user('sanctum');
        if ($user && $user->status !== 'active') {
            abort(403, 'Tài khoản đã bị khóa hoặc vô hiệu hóa.');
        }
        $resolved = $this->wishlists->resolveWishlist($user, $request->header('X-Guest-Token'));

        return [$resolved['wishlist'], $resolved['guest_token']];
    }
}
