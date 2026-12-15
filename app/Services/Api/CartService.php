<?php

namespace App\Services\Api;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Module Cart: giỏ guest (guest token server cấp, chỉ lưu bản băm SHA-256 vào
 * carts.session_id) và giỏ customer (Sanctum). Giá/tổng tiền luôn tính lại ở
 * server từ variant/product hiện tại; unit_price trên cart_items chỉ là
 * snapshot tham chiếu. Giỏ KHÔNG giữ chỗ tồn kho — reserve chỉ khi đặt đơn.
 * Coupon áp vào giỏ không ghi coupon_usages (chỉ ghi khi đặt đơn thật).
 */
class CartService
{
    public const MAX_QUANTITY_PER_LINE = 99;

    public const GUEST_CART_TTL_DAYS = 30;

    /** @return array{cart: Cart, guest_token: ?string} guest_token chỉ trả khi vừa cấp mới */
    public function resolveCart(?User $user, ?string $guestToken): array
    {
        if ($user) {
            $cart = Cart::query()->where('user_id', $user->id)->where('status', 'active')
                ->latest('id')->first()
                ?? Cart::create(['user_id' => $user->id, 'status' => 'active']);

            return ['cart' => $cart, 'guest_token' => null];
        }

        if ($guestToken) {
            $cart = Cart::query()->where('session_id', $this->hashToken($guestToken))
                ->where('status', 'active')->whereNull('user_id')->latest('id')->first();
            if ($cart && ! $this->isExpired($cart)) {
                return ['cart' => $cart, 'guest_token' => null];
            }
            if ($cart) {
                $cart->update(['status' => 'expired']);
            }
        }

        $token = Str::random(64);
        $cart = Cart::create([
            'session_id' => $this->hashToken($token),
            'status' => 'active',
            'expires_at' => now()->addDays(self::GUEST_CART_TTL_DAYS),
        ]);

        return ['cart' => $cart, 'guest_token' => $token];
    }

    public function addItem(Cart $cart, int $variantId, int $quantity): Cart
    {
        return DB::transaction(function () use ($cart, $variantId, $quantity) {
            $cart = Cart::query()->lockForUpdate()->findOrFail($cart->id);
            $variant = $this->sellableVariant($variantId);
            $item = $cart->items()->where('product_variant_id', $variant->id)->lockForUpdate()->first();
            $newQty = ($item?->quantity ?? 0) + $quantity;
            $this->assertQuantityAvailable($variant, $newQty);

            if ($item) {
                $item->update(['quantity' => $newQty, 'unit_price' => $variant->effectivePrice()]);
            } else {
                $cart->items()->create([
                    'product_variant_id' => $variant->id,
                    'quantity' => $newQty,
                    'unit_price' => $variant->effectivePrice(),
                ]);
            }
            $this->touchCart($cart);

            return $cart->fresh();
        });
    }

    /** Cập nhật số lượng và/hoặc đổi variant (cùng sản phẩm). Gộp dòng nếu trùng variant đích. */
    public function updateItem(Cart $cart, int $itemId, ?int $quantity, ?int $newVariantId): Cart
    {
        return DB::transaction(function () use ($cart, $itemId, $quantity, $newVariantId) {
            $cart = Cart::query()->lockForUpdate()->findOrFail($cart->id);
            $item = $cart->items()->lockForUpdate()->find($itemId);
            if (! $item) {
                throw ValidationException::withMessages(['item' => 'Sản phẩm không có trong giỏ hàng của bạn.']);
            }

            $targetVariantId = $newVariantId ?? $item->product_variant_id;
            $variant = $this->sellableVariant($targetVariantId);
            if ($newVariantId && $newVariantId !== $item->product_variant_id) {
                $current = ProductVariant::withTrashed()->find($item->product_variant_id);
                if (! $current || $current->product_id !== $variant->product_id) {
                    throw ValidationException::withMessages([
                        'product_variant_id' => 'Chỉ được đổi màu/size trong cùng một sản phẩm.',
                    ]);
                }
            }

            $targetQty = $quantity ?? $item->quantity;
            $existing = $cart->items()->where('product_variant_id', $variant->id)
                ->whereKeyNot($item->id)->lockForUpdate()->first();
            $finalQty = $targetQty + ($existing?->quantity ?? 0);
            $this->assertQuantityAvailable($variant, $finalQty);

            if ($existing) {
                $existing->update(['quantity' => $finalQty, 'unit_price' => $variant->effectivePrice()]);
                $item->delete();
            } else {
                $item->update([
                    'product_variant_id' => $variant->id,
                    'quantity' => $finalQty,
                    'unit_price' => $variant->effectivePrice(),
                ]);
            }
            $this->touchCart($cart);

            return $cart->fresh();
        });
    }

    public function removeItem(Cart $cart, int $itemId): Cart
    {
        return DB::transaction(function () use ($cart, $itemId) {
            $cart = Cart::query()->lockForUpdate()->findOrFail($cart->id);
            $item = $cart->items()->lockForUpdate()->find($itemId);
            if (! $item) {
                throw ValidationException::withMessages(['item' => 'Sản phẩm không có trong giỏ hàng của bạn.']);
            }
            $item->delete();
            if ($cart->items()->count() === 0) {
                $cart->update(['coupon_code' => null]);
            }
            $this->touchCart($cart);

            return $cart->fresh();
        });
    }

    public function clear(Cart $cart): Cart
    {
        return DB::transaction(function () use ($cart) {
            $cart = Cart::query()->lockForUpdate()->findOrFail($cart->id);
            $cart->items()->delete();
            $cart->update(['coupon_code' => null]);
            $this->touchCart($cart);

            return $cart->fresh();
        });
    }

    public function applyCoupon(Cart $cart, string $code): Cart
    {
        return DB::transaction(function () use ($cart, $code) {
            $cart = Cart::query()->lockForUpdate()->findOrFail($cart->id);
            $subtotal = $this->subtotal($cart);
            if (bccomp($subtotal, '0', 2) <= 0) {
                throw ValidationException::withMessages(['code' => 'Giỏ hàng trống, chưa thể áp mã giảm giá.']);
            }
            // Kiểm tra đầy đủ (hạn/giới hạn/đơn tối thiểu); lỗi nghiệp vụ -> 422 ở controller.
            $this->validateCoupon(strtoupper(trim($code)), $subtotal, $cart->user_id);
            $cart->update(['coupon_code' => strtoupper(trim($code))]);
            $this->touchCart($cart);

            return $cart->fresh();
        });
    }

    public function removeCoupon(Cart $cart): Cart
    {
        $cart->update(['coupon_code' => null]);
        $this->touchCart($cart);

        return $cart->fresh();
    }

    /**
     * Gộp giỏ guest vào giỏ customer khi đăng nhập: không trùng variant,
     * số lượng cộng dồn nhưng chặn theo tồn khả dụng (phần vượt bị cắt và báo lại).
     *
     * @return array{cart: Cart, merged_lines: int, capped: array<int, array{sku: string, requested: int, kept: int}>}
     */
    public function mergeGuestCart(User $user, ?string $guestToken): array
    {
        if (! $guestToken) {
            throw ValidationException::withMessages(['guest_token' => 'Thiếu guest token để gộp giỏ hàng.']);
        }

        return DB::transaction(function () use ($user, $guestToken) {
            $guest = Cart::query()->where('session_id', $this->hashToken($guestToken))
                ->where('status', 'active')->whereNull('user_id')->lockForUpdate()->first();
            $customer = Cart::query()->where('user_id', $user->id)->where('status', 'active')
                ->lockForUpdate()->latest('id')->first()
                ?? Cart::create(['user_id' => $user->id, 'status' => 'active']);

            if (! $guest || $this->isExpired($guest)) {
                if ($guest) {
                    $guest->update(['status' => 'expired']);
                }

                return ['cart' => $customer->fresh(), 'merged_lines' => 0, 'capped' => []];
            }

            $merged = 0;
            $capped = [];
            foreach ($guest->items()->lockForUpdate()->get() as $guestItem) {
                $variant = ProductVariant::query()->with('product', 'inventory')->find($guestItem->product_variant_id);
                if (! $variant || ! $this->isSellable($variant)) {
                    continue;
                }
                $existing = $customer->items()->where('product_variant_id', $variant->id)->lockForUpdate()->first();
                $requested = ($existing?->quantity ?? 0) + $guestItem->quantity;
                $kept = min($requested, $this->availableOf($variant), self::MAX_QUANTITY_PER_LINE);
                if ($kept < $requested) {
                    $capped[] = ['sku' => $variant->sku, 'requested' => $requested, 'kept' => $kept];
                }
                if ($kept <= 0) {
                    $existing?->delete();
                    continue;
                }
                if ($existing) {
                    $existing->update(['quantity' => $kept, 'unit_price' => $variant->effectivePrice()]);
                } else {
                    $customer->items()->create([
                        'product_variant_id' => $variant->id,
                        'quantity' => $kept,
                        'unit_price' => $variant->effectivePrice(),
                    ]);
                }
                $merged++;
            }

            if (! $customer->coupon_code && $guest->coupon_code) {
                $customer->update(['coupon_code' => $guest->coupon_code]);
            }
            $guest->items()->delete();
            $guest->update(['status' => 'merged', 'coupon_code' => null]);
            $this->touchCart($customer);

            return ['cart' => $customer->fresh(), 'merged_lines' => $merged, 'capped' => $capped];
        });
    }

    /** Cấu trúc dữ liệu giỏ trả API: giá/tổng tính tươi ở server. */
    public function present(Cart $cart, ?string $newGuestToken = null): array
    {
        $cart->loadMissing([
            'items.variant.product.images', 'items.variant.product.categories',
            'items.variant.color', 'items.variant.size', 'items.variant.inventory',
            'items.variant.product.variants.color', 'items.variant.product.variants.size',
            'items.variant.product.variants.inventory',
        ]);

        $items = [];
        $subtotal = '0.00';
        foreach ($cart->items as $item) {
            $variant = $item->variant;
            $product = $variant?->product;
            $unitPrice = $variant ? $variant->effectivePrice() : (string) $item->unit_price;
            $lineTotal = bcmul($unitPrice, (string) $item->quantity, 2);
            $subtotal = bcadd($subtotal, $lineTotal, 2);
            $available = $variant ? $this->availableOf($variant) : 0;
            $sellable = $variant && $this->isSellable($variant);
            $image = $product?->images->firstWhere('is_primary', true) ?? $product?->images->first();

            $items[] = [
                'id' => $item->id,
                'product_variant_id' => $item->product_variant_id,
                'quantity' => $item->quantity,
                'unit_price' => $unitPrice,
                'unit_price_snapshot' => (string) $item->unit_price,
                'price_changed' => bccomp($unitPrice, (string) $item->unit_price, 2) !== 0,
                'compare_at_price' => $variant?->compare_at_price,
                'line_total' => $lineTotal,
                'quantity_available' => $available,
                'in_stock' => $sellable && $available > 0,
                'is_available' => $sellable && $available >= $item->quantity,
                'issue' => ! $sellable
                    ? 'Sản phẩm đã ngừng kinh doanh.'
                    : ($available <= 0 ? 'Đã hết hàng.' : ($available < $item->quantity ? "Chỉ còn {$available} sản phẩm." : null)),
                'variant' => $variant ? [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'color' => $variant->color ? ['id' => $variant->color->id, 'name' => $variant->color->name, 'slug' => $variant->color->slug, 'hex_code' => $variant->color->hex_code] : null,
                    'size' => $variant->size ? ['id' => $variant->size->id, 'name' => $variant->size->name, 'code' => $variant->size->code] : null,
                ] : null,
                'product' => $product ? [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'category' => $product->categories->first()?->name,
                    'image_url' => $image ? $this->imageUrl($image->image_path) : null,
                ] : null,
                // Biến thể cùng sản phẩm để storefront dựng chọn màu/size trong giỏ.
                'available_variants' => $product ? $product->variants
                    ->where('status', 'active')
                    ->map(fn (ProductVariant $v) => [
                        'id' => $v->id, 'sku' => $v->sku,
                        'color' => $v->color?->name, 'size' => $v->size?->code ?? $v->size?->name,
                        'price' => $v->effectivePrice(),
                        'compare_at_price' => $v->compare_at_price,
                        'quantity_available' => $this->availableOf($v),
                    ])->values()->all() : [],
            ];
        }

        [$couponData, $discount, $shippingDiscount, $shipping] = $this->totals($cart, $subtotal);
        $grand = bcsub(bcadd($subtotal, $shipping['fee'], 2), $discount, 2);

        return [
            'id' => $cart->id,
            'status' => $cart->status,
            'is_guest' => $cart->user_id === null,
            'guest_token' => $newGuestToken,
            'expires_at' => $cart->expires_at?->toIso8601String(),
            'items' => $items,
            'item_count' => count($items),
            'total_quantity' => array_sum(array_column($items, 'quantity')),
            'coupon' => $couponData,
            'totals' => [
                'currency' => 'VND',
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'shipping_fee' => $shipping['fee'],
                'shipping_discount' => $shippingDiscount,
                'grand_total' => $grand,
                'free_shipping_threshold' => $shipping['threshold'],
                'amount_to_free_shipping' => $shipping['amount_to_free'],
                'shipping_method' => $shipping['method'],
                // Phí giao lấy từ shipping_methods seed — mức dự kiến, chưa chốt chính thức.
                'shipping_is_estimate' => true,
                'shipping_note' => 'Phí giao dự kiến theo phương thức giao tiêu chuẩn, sẽ xác nhận chính thức khi đặt hàng.',
            ],
            'updated_at' => $cart->updated_at?->toIso8601String(),
        ];
    }

    // ---- nội bộ ----

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    private function isExpired(Cart $cart): bool
    {
        return $cart->expires_at !== null && $cart->expires_at->isPast();
    }

    private function touchCart(Cart $cart): void
    {
        $attrs = ['updated_at' => now()];
        if ($cart->user_id === null) {
            $attrs['expires_at'] = now()->addDays(self::GUEST_CART_TTL_DAYS);
        }
        $cart->forceFill($attrs)->save();
    }

    private function sellableVariant(int $variantId): ProductVariant
    {
        $variant = ProductVariant::query()->with('product', 'inventory')->find($variantId);
        if (! $variant || ! $this->isSellable($variant)) {
            throw ValidationException::withMessages([
                'product_variant_id' => 'Biến thể sản phẩm không tồn tại hoặc đã ngừng kinh doanh.',
            ]);
        }

        return $variant;
    }

    private function isSellable(ProductVariant $variant): bool
    {
        $product = $variant->product;

        return $variant->status === 'active'
            && $product !== null
            && $product->status === 'active'
            && ($product->published_at === null || $product->published_at->isPast());
    }

    private function availableOf(ProductVariant $variant): int
    {
        $variant->loadMissing('inventory');

        return (int) $variant->inventory->sum('quantity_available');
    }

    private function assertQuantityAvailable(ProductVariant $variant, int $quantity): void
    {
        if ($quantity > self::MAX_QUANTITY_PER_LINE) {
            throw ValidationException::withMessages([
                'quantity' => 'Mỗi sản phẩm trong giỏ tối đa '.self::MAX_QUANTITY_PER_LINE.' chiếc.',
            ]);
        }
        $available = $this->availableOf($variant);
        if ($available <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Sản phẩm đã hết hàng.']);
        }
        if ($quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => "Chỉ còn {$available} sản phẩm có thể mua.",
            ]);
        }
    }

    private function subtotal(Cart $cart): string
    {
        $cart->loadMissing('items.variant.product');
        $subtotal = '0.00';
        foreach ($cart->items as $item) {
            $price = $item->variant ? $item->variant->effectivePrice() : (string) $item->unit_price;
            $subtotal = bcadd($subtotal, bcmul($price, (string) $item->quantity, 2), 2);
        }

        return $subtotal;
    }

    /** @return array{0: ?array, 1: string, 2: string, 3: array} coupon, discount, shippingDiscount, shipping */
    private function totals(Cart $cart, string $subtotal): array
    {
        $method = ShippingMethod::query()->where('code', 'standard')->where('is_active', true)->first()
            ?? ShippingMethod::query()->where('is_active', true)->orderBy('sort_order')->first();
        $baseFee = $method ? (string) $method->base_fee : '35000.00';
        $threshold = $method?->free_shipping_threshold !== null ? (string) $method->free_shipping_threshold : '1500000.00';

        $couponData = null;
        $discount = '0.00';
        $freeShipping = false;
        if ($cart->coupon_code) {
            try {
                [$coupon, $discount, $freeShipping] = $this->validateCoupon($cart->coupon_code, $subtotal, $cart->user_id);
                $couponData = [
                    'code' => $coupon->code, 'name' => $coupon->name,
                    'discount_type' => $coupon->discount_type,
                    'discount_value' => (string) $coupon->discount_value,
                    'valid' => true, 'message' => null,
                ];
            } catch (DomainException $e) {
                // Mã không còn hợp lệ (hết hạn/đơn tối thiểu sau khi sửa giỏ): giữ mã, giảm = 0, báo rõ.
                $couponData = ['code' => $cart->coupon_code, 'valid' => false, 'message' => $e->getMessage()];
                $discount = '0.00';
            }
        }

        $net = bcsub($subtotal, $discount, 2);
        $fee = '0.00';
        if (bccomp($subtotal, '0', 2) > 0 && bccomp($net, $threshold, 2) < 0) {
            $fee = $baseFee;
        }
        $shippingDiscount = '0.00';
        if ($freeShipping && bccomp($fee, '0', 2) > 0) {
            $shippingDiscount = $fee;
            $fee = '0.00';
        }

        return [$couponData, $discount, $shippingDiscount, [
            'fee' => $fee,
            'threshold' => $threshold,
            'amount_to_free' => bccomp($net, $threshold, 2) >= 0 ? '0.00' : bcsub($threshold, $net, 2),
            'method' => $method ? ['code' => $method->code, 'name' => $method->name, 'base_fee' => $baseFee] : null,
        ]];
    }

    /** @return array{0: Coupon, 1: string, 2: bool} coupon, discount (không gồm phí giao), freeShipping */
    private function validateCoupon(string $code, string $subtotal, ?int $userId): array
    {
        $coupon = Coupon::query()->where('code', $code)->first();
        if (! $coupon) {
            throw new DomainException("Mã giảm giá {$code} không tồn tại.");
        }
        if ($coupon->status !== 'active'
            || ($coupon->starts_at && $coupon->starts_at->isFuture())
            || ($coupon->expires_at && $coupon->expires_at->isPast())) {
            throw new DomainException("Mã giảm giá {$coupon->code} không còn hiệu lực.");
        }
        if ($coupon->min_order_amount && bccomp($subtotal, (string) $coupon->min_order_amount, 2) < 0) {
            throw new DomainException("Đơn chưa đạt giá trị tối thiểu để dùng mã {$coupon->code}.");
        }
        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw new DomainException("Mã giảm giá {$coupon->code} đã hết lượt sử dụng.");
        }
        // Giới hạn theo khách chỉ kiểm tra được khi đã đăng nhập; guest kiểm tra lại khi đặt đơn.
        if ($coupon->usage_limit_per_user !== null && $userId) {
            $usedByUser = CouponUsage::query()->where('coupon_id', $coupon->id)->where('user_id', $userId)->count();
            if ($usedByUser >= $coupon->usage_limit_per_user) {
                throw new DomainException("Bạn đã dùng hết lượt mã {$coupon->code}.");
            }
        }

        $discount = match ($coupon->discount_type) {
            'percentage' => bcdiv(bcmul($subtotal, (string) $coupon->discount_value, 2), '100', 2),
            'fixed', 'fixed_amount' => bcadd((string) $coupon->discount_value, '0', 2),
            'free_shipping' => '0.00',
            default => throw new DomainException("Loại giảm giá {$coupon->discount_type} chưa được hỗ trợ."),
        };
        if ($coupon->max_discount_amount && bccomp($discount, (string) $coupon->max_discount_amount, 2) > 0) {
            $discount = bcadd((string) $coupon->max_discount_amount, '0', 2);
        }
        if (bccomp($discount, $subtotal, 2) > 0) {
            $discount = $subtotal;
        }

        return [$coupon, $discount, $coupon->discount_type === 'free_shipping'];
    }

    private function imageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return url('/'.ltrim($path, '/'));
    }
}
