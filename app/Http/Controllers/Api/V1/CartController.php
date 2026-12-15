<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Cart\AddCartItemRequest;
use App\Http\Requests\Api\V1\Cart\ApplyCouponRequest;
use App\Http\Requests\Api\V1\Cart\MergeCartRequest;
use App\Http\Requests\Api\V1\Cart\UpdateCartItemRequest;
use App\Models\Cart;
use App\Services\Api\CartService;
use App\Support\ApiResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Giỏ hàng guest (header X-Guest-Token, server cấp) và customer (Bearer Sanctum).
 * Mọi thao tác chỉ chạm giỏ của chính chủ token/tài khoản — item của giỏ khác
 * trả lỗi như không tồn tại (chống IDOR). Giá/tổng tiền do server tính.
 */
class CartController extends Controller
{
    public function __construct(private readonly CartService $carts) {}

    public function show(Request $request): JsonResponse
    {
        [$cart, $newToken] = $this->resolve($request);

        return ApiResponse::success($this->carts->present($cart, $newToken), 'Lấy giỏ hàng thành công.');
    }

    public function addItem(AddCartItemRequest $request): JsonResponse
    {
        [$cart, $newToken] = $this->resolve($request);
        $data = $request->validated();
        $cart = $this->carts->addItem($cart, (int) $data['product_variant_id'], (int) ($data['quantity'] ?? 1));

        return ApiResponse::success($this->carts->present($cart, $newToken), 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    public function updateItem(UpdateCartItemRequest $request, int $item): JsonResponse
    {
        [$cart, $newToken] = $this->resolve($request);
        $data = $request->validated();
        $cart = $this->carts->updateItem(
            $cart, $item,
            isset($data['quantity']) ? (int) $data['quantity'] : null,
            isset($data['product_variant_id']) ? (int) $data['product_variant_id'] : null,
        );

        return ApiResponse::success($this->carts->present($cart, $newToken), 'Đã cập nhật giỏ hàng.');
    }

    public function removeItem(Request $request, int $item): JsonResponse
    {
        [$cart, $newToken] = $this->resolve($request);
        $cart = $this->carts->removeItem($cart, $item);

        return ApiResponse::success($this->carts->present($cart, $newToken), 'Đã xoá sản phẩm khỏi giỏ hàng.');
    }

    public function clear(Request $request): JsonResponse
    {
        [$cart, $newToken] = $this->resolve($request);
        $cart = $this->carts->clear($cart);

        return ApiResponse::success($this->carts->present($cart, $newToken), 'Đã xoá toàn bộ giỏ hàng.');
    }

    public function applyCoupon(ApplyCouponRequest $request): JsonResponse
    {
        [$cart, $newToken] = $this->resolve($request);
        try {
            $cart = $this->carts->applyCoupon($cart, $request->validated()['code']);
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['code' => $e->getMessage()]);
        }

        return ApiResponse::success($this->carts->present($cart, $newToken), 'Đã áp dụng mã giảm giá.');
    }

    public function removeCoupon(Request $request): JsonResponse
    {
        [$cart, $newToken] = $this->resolve($request);
        $cart = $this->carts->removeCoupon($cart);

        return ApiResponse::success($this->carts->present($cart, $newToken), 'Đã gỡ mã giảm giá.');
    }

    /** Gộp giỏ guest vào giỏ customer (route yêu cầu auth:sanctum). */
    public function merge(MergeCartRequest $request): JsonResponse
    {
        $guestToken = $request->validated()['guest_token'] ?? $request->header('X-Guest-Token');
        $result = $this->carts->mergeGuestCart($request->user(), $guestToken);
        $data = $this->carts->present($result['cart']);
        $data['merge'] = ['merged_lines' => $result['merged_lines'], 'capped' => $result['capped']];

        return ApiResponse::success($data, 'Đã gộp giỏ hàng vào tài khoản của bạn.');
    }

    /** @return array{0: Cart, 1: ?string} */
    private function resolve(Request $request): array
    {
        $user = $request->user('sanctum');
        if ($user && $user->status !== 'active') {
            abort(403, 'Tài khoản đã bị khóa hoặc vô hiệu hóa.');
        }
        $resolved = $this->carts->resolveCart($user, $request->header('X-Guest-Token'));

        return [$resolved['cart'], $resolved['guest_token']];
    }
}
