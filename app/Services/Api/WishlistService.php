<?php

namespace App\Services\Api;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Module Wishlist: danh sách yêu thích guest (dùng CHUNG guest token với
 * Cart — server cấp, database chỉ lưu bản băm SHA-256 vào wishlists.session_id
 * giống carts.session_id) và customer (Sanctum, wishlist "default" của tài
 * khoản). Thêm sản phẩm idempotent (không trùng), gộp guest -> customer khi
 * đăng nhập/đăng ký không trùng. Dữ liệu trả về luôn tươi từ product/variant
 * hiện tại; sản phẩm ngừng bán/hết hàng vẫn hiển thị kèm trạng thái rõ,
 * không tự xóa âm thầm khỏi danh sách của khách.
 */
class WishlistService
{
    public const GUEST_WISHLIST_TTL_DAYS = 30;

    public const MAX_ITEMS = 200;

    /**
     * @return array{wishlist: Wishlist, guest_token: ?string} guest_token chỉ trả khi vừa cấp mới
     */
    public function resolveWishlist(?User $user, ?string $guestToken): array
    {
        if ($user) {
            $wishlist = Wishlist::query()->where('user_id', $user->id)->where('name', 'default')->first()
                ?? Wishlist::create(['user_id' => $user->id, 'name' => 'default']);

            return ['wishlist' => $wishlist, 'guest_token' => null];
        }

        if ($guestToken) {
            $hash = $this->hashToken($guestToken);
            $wishlist = Wishlist::query()->where('session_id', $hash)->whereNull('user_id')->latest('id')->first();
            if ($wishlist && ! $this->isExpired($wishlist)) {
                return ['wishlist' => $wishlist, 'guest_token' => null];
            }
            if ($wishlist) {
                $wishlist->delete(); // hết hạn: xóa hẳn (cascade items), tạo lại bên dưới
            }
            // Token do server cấp trước đó (đã có giỏ guest cùng token): gắn
            // wishlist vào đúng token đó để giỏ + yêu thích dùng chung một token.
            $knownCart = Cart::query()->where('session_id', $hash)->where('status', 'active')
                ->whereNull('user_id')->exists();
            if ($knownCart) {
                return ['wishlist' => $this->createGuestWishlist($hash), 'guest_token' => null];
            }
        }

        // Chưa có token (hoặc token lạ/không do server cấp): cấp token mới và
        // tạo kèm giỏ guest cùng token để Cart API tái sử dụng, không cấp
        // token khác làm mồ côi wishlist vừa tạo.
        $token = Str::random(64);
        $hash = $this->hashToken($token);
        Cart::create([
            'session_id' => $hash,
            'status' => 'active',
            'expires_at' => now()->addDays(CartService::GUEST_CART_TTL_DAYS),
        ]);

        return ['wishlist' => $this->createGuestWishlist($hash), 'guest_token' => $token];
    }

    /** Thêm sản phẩm (idempotent: đã có thì giữ nguyên, không tạo dòng trùng). */
    public function addItem(Wishlist $wishlist, int $productId, ?int $variantId = null): Wishlist
    {
        return DB::transaction(function () use ($wishlist, $productId, $variantId) {
            $wishlist = Wishlist::query()->lockForUpdate()->findOrFail($wishlist->id);
            $product = Product::query()->find($productId);
            if (! $product || ! $this->isPublished($product)) {
                throw ValidationException::withMessages([
                    'product_id' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.',
                ]);
            }
            if ($variantId !== null) {
                $variant = ProductVariant::query()->find($variantId);
                if (! $variant || $variant->product_id !== $product->id) {
                    throw ValidationException::withMessages([
                        'product_variant_id' => 'Biến thể không thuộc sản phẩm này.',
                    ]);
                }
            }

            $existing = $wishlist->items()->where('product_id', $product->id)->lockForUpdate()->first();
            if (! $existing) {
                if ($wishlist->items()->count() >= self::MAX_ITEMS) {
                    throw ValidationException::withMessages([
                        'product_id' => 'Danh sách yêu thích đã đạt tối đa '.self::MAX_ITEMS.' sản phẩm.',
                    ]);
                }
                $wishlist->items()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => $variantId,
                ]);
            } elseif ($variantId !== null && $existing->product_variant_id !== $variantId) {
                $existing->update(['product_variant_id' => $variantId]);
            }
            $this->touchWishlist($wishlist);

            return $wishlist->fresh();
        });
    }

    /** Xóa một sản phẩm khỏi wishlist của chính chủ (không có -> lỗi như không tồn tại). */
    public function removeItem(Wishlist $wishlist, int $productId): Wishlist
    {
        return DB::transaction(function () use ($wishlist, $productId) {
            $wishlist = Wishlist::query()->lockForUpdate()->findOrFail($wishlist->id);
            $item = $wishlist->items()->where('product_id', $productId)->lockForUpdate()->first();
            if (! $item) {
                throw ValidationException::withMessages([
                    'product' => 'Sản phẩm không có trong danh sách yêu thích của bạn.',
                ]);
            }
            $item->delete();
            $this->touchWishlist($wishlist);

            return $wishlist->fresh();
        });
    }

    public function clear(Wishlist $wishlist): Wishlist
    {
        return DB::transaction(function () use ($wishlist) {
            $wishlist = Wishlist::query()->lockForUpdate()->findOrFail($wishlist->id);
            $wishlist->items()->delete();
            $this->touchWishlist($wishlist);

            return $wishlist->fresh();
        });
    }

    /**
     * Kiểm tra nhiều sản phẩm cùng lúc (trạng thái tim/badge):
     * trả về các product_id trong danh sách gửi lên đang nằm trong wishlist.
     *
     * @param  array<int, int>  $productIds
     * @return array<int, int>
     */
    public function checkProducts(Wishlist $wishlist, array $productIds): array
    {
        if (! $productIds) {
            return [];
        }

        return $wishlist->items()->whereIn('product_id', $productIds)
            ->pluck('product_id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Gộp wishlist guest vào wishlist customer khi đăng nhập/đăng ký:
     * không trùng sản phẩm, sản phẩm ngừng bán vẫn giữ (hiển thị trạng thái),
     * wishlist guest bị xóa sau khi gộp.
     *
     * @return array{wishlist: Wishlist, merged_items: int}
     */
    public function mergeGuestWishlist(User $user, ?string $guestToken): array
    {
        if (! $guestToken) {
            throw ValidationException::withMessages(['guest_token' => 'Thiếu guest token để gộp danh sách yêu thích.']);
        }

        return DB::transaction(function () use ($user, $guestToken) {
            $guest = Wishlist::query()->where('session_id', $this->hashToken($guestToken))
                ->whereNull('user_id')->lockForUpdate()->latest('id')->first();
            $customer = Wishlist::query()->where('user_id', $user->id)->where('name', 'default')
                ->lockForUpdate()->first()
                ?? Wishlist::create(['user_id' => $user->id, 'name' => 'default']);

            if (! $guest || $this->isExpired($guest)) {
                $guest?->delete();

                return ['wishlist' => $customer->fresh(), 'merged_items' => 0];
            }

            $existingIds = $customer->items()->lockForUpdate()->pluck('product_id')->all();
            $merged = 0;
            foreach ($guest->items()->lockForUpdate()->get() as $guestItem) {
                if (in_array($guestItem->product_id, $existingIds, true)) {
                    continue;
                }
                if (count($existingIds) >= self::MAX_ITEMS) {
                    break;
                }
                $customer->items()->create([
                    'product_id' => $guestItem->product_id,
                    'product_variant_id' => $guestItem->product_variant_id,
                ]);
                $existingIds[] = $guestItem->product_id;
                $merged++;
            }
            $guest->delete(); // cascade xóa items guest đã gộp
            $this->touchWishlist($customer);

            return ['wishlist' => $customer->fresh(), 'merged_items' => $merged];
        });
    }

    /** Cấu trúc dữ liệu wishlist trả API: giá/tồn/trạng thái tươi ở server. */
    public function present(Wishlist $wishlist, ?string $newGuestToken = null): array
    {
        $wishlist->loadMissing([
            'items.product.images', 'items.product.categories',
            'items.product.variants.color', 'items.product.variants.size',
            'items.product.variants.inventory',
        ]);

        $items = [];
        foreach ($wishlist->items->sortByDesc('id') as $item) {
            $product = $item->product;
            if (! $product) {
                continue; // product bị xóa cứng: FK cascade đã xóa item, phòng thủ thêm
            }
            $published = $this->isPublished($product);
            $variants = $product->variants->where('status', 'active')->map(fn (ProductVariant $v) => [
                'id' => $v->id,
                'sku' => $v->sku,
                'color' => $v->color ? ['id' => $v->color->id, 'name' => $v->color->name, 'slug' => $v->color->slug, 'hex_code' => $v->color->hex_code] : null,
                'size' => $v->size ? ['id' => $v->size->id, 'name' => $v->size->name, 'code' => $v->size->code] : null,
                'price' => $v->effectivePrice(),
                'compare_at_price' => $v->compare_at_price,
                'quantity_available' => $this->availableOf($v),
            ])->values()->all();
            $totalAvailable = array_sum(array_column($variants, 'quantity_available'));
            $image = $product->images->firstWhere('is_primary', true) ?? $product->images->first();

            $items[] = [
                'id' => $item->id,
                'product_id' => $product->id,
                'product_variant_id' => $item->product_variant_id,
                'added_at' => $item->created_at?->toIso8601String(),
                'is_published' => $published,
                'in_stock' => $published && $totalAvailable > 0,
                'quantity_available' => $totalAvailable,
                'issue' => ! $published
                    ? 'Sản phẩm đã ngừng kinh doanh.'
                    : ($totalAvailable <= 0 ? 'Đã hết hàng.' : null),
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'category' => $product->categories->first()?->name,
                    'image_url' => $image ? $this->imageUrl($image->image_path) : null,
                    'price' => (string) $product->price,
                    'compare_at_price' => $product->compare_at_price,
                    'status' => $product->status,
                ],
                // Biến thể để drawer dựng chọn màu/size + thêm giỏ đúng variant.
                'variants' => $variants,
            ];
        }

        $data = [
            'id' => $wishlist->id,
            'is_guest' => $wishlist->user_id === null,
            'item_count' => count($items),
            'product_ids' => array_column($items, 'product_id'),
            'items' => $items,
            'expires_at' => $wishlist->expires_at?->toIso8601String(),
        ];
        if ($newGuestToken) {
            $data['guest_token'] = $newGuestToken;
        }

        return $data;
    }

    private function createGuestWishlist(string $hash): Wishlist
    {
        return Wishlist::create([
            'user_id' => null,
            'session_id' => $hash,
            'name' => 'default',
            'expires_at' => now()->addDays(self::GUEST_WISHLIST_TTL_DAYS),
        ]);
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    private function isExpired(Wishlist $wishlist): bool
    {
        return $wishlist->expires_at !== null && $wishlist->expires_at->isPast();
    }

    private function touchWishlist(Wishlist $wishlist): void
    {
        $attrs = ['updated_at' => now()];
        if ($wishlist->user_id === null) {
            $attrs['expires_at'] = now()->addDays(self::GUEST_WISHLIST_TTL_DAYS);
        }
        $wishlist->forceFill($attrs)->save();
    }

    private function isPublished(Product $product): bool
    {
        return $product->status === 'active'
            && ($product->published_at === null || $product->published_at->isPast());
    }

    private function availableOf(ProductVariant $variant): int
    {
        $variant->loadMissing('inventory');

        return (int) $variant->inventory->sum('quantity_available');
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
