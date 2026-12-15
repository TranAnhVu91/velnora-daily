<?php

namespace Tests\Feature\Api;

use App\Models\Cart;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\Size;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Hash;

class CartApiTest extends ApiTestCase
{
    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        $this->warehouse = Warehouse::factory()->create();
        ShippingMethod::factory()->create([
            'code' => 'standard', 'base_fee' => 35000, 'free_shipping_threshold' => 1500000, 'is_active' => true,
        ]);
    }

    private function variant(int $stock = 10, int $price = 600000, array $productAttrs = [], array $variantAttrs = []): ProductVariant
    {
        $product = Product::factory()->create(array_merge([
            'status' => 'active', 'published_at' => now()->subDay(), 'price' => $price,
        ], $productAttrs));
        $variant = ProductVariant::factory()->create(array_merge([
            'product_id' => $product->id, 'status' => 'active', 'price' => $price,
        ], $variantAttrs));
        Inventory::factory()->create([
            'product_variant_id' => $variant->id, 'warehouse_id' => $this->warehouse->id,
            'quantity_on_hand' => $stock, 'quantity_reserved' => 0,
        ]);

        return $variant->fresh();
    }

    private function guestHeaders(string $token): array
    {
        return ['X-Guest-Token' => $token];
    }

    public function test_guest_cart_created_with_server_token_and_add_update_remove_clear(): void
    {
        $variant = $this->variant(stock: 5);

        $first = $this->getJson('/api/v1/cart')->assertOk()
            ->assertJsonPath('data.is_guest', true)
            ->assertJsonPath('data.item_count', 0);
        $token = $first->json('data.guest_token');
        $this->assertNotEmpty($token);
        // DB chỉ lưu bản băm, không lưu token gốc.
        $this->assertDatabaseMissing('carts', ['session_id' => $token]);
        $this->assertDatabaseHas('carts', ['session_id' => hash('sha256', $token)]);

        $added = $this->withHeaders($this->guestHeaders($token))
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 2, 'price' => 1])
            ->assertOk()
            ->assertJsonPath('data.total_quantity', 2)
            // Giá client gửi bị bỏ qua: tổng tính theo giá server.
            ->assertJsonPath('data.totals.subtotal', '1200000.00')
            ->assertJsonPath('data.totals.shipping_fee', '35000.00')
            ->assertJsonPath('data.totals.grand_total', '1235000.00')
            ->assertJsonPath('data.guest_token', null);
        $itemId = $added->json('data.items.0.id');

        // Thêm trùng variant -> cộng dồn một dòng.
        $this->withHeaders($this->guestHeaders($token))
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 1])
            ->assertOk()->assertJsonPath('data.item_count', 1)->assertJsonPath('data.total_quantity', 3);

        $this->withHeaders($this->guestHeaders($token))
            ->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => 1])
            ->assertOk()->assertJsonPath('data.total_quantity', 1);

        $this->withHeaders($this->guestHeaders($token))
            ->deleteJson("/api/v1/cart/items/{$itemId}")
            ->assertOk()->assertJsonPath('data.item_count', 0);

        $this->withHeaders($this->guestHeaders($token))
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 1])->assertOk();
        $this->withHeaders($this->guestHeaders($token))
            ->deleteJson('/api/v1/cart')->assertOk()->assertJsonPath('data.item_count', 0);
    }

    public function test_guest_and_customer_cannot_access_other_cart_items(): void
    {
        $variant = $this->variant();
        $tokenA = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $itemId = $this->withHeaders($this->guestHeaders($tokenA))
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 1])
            ->json('data.items.0.id');

        // Guest khác: giỏ riêng trống, sửa/xóa item của A bị chặn.
        $this->flushHeaders();
        $tokenB = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $this->withHeaders($this->guestHeaders($tokenB))->getJson('/api/v1/cart')
            ->assertOk()->assertJsonPath('data.item_count', 0);
        $this->withHeaders($this->guestHeaders($tokenB))
            ->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => 2])->assertUnprocessable();
        $this->withHeaders($this->guestHeaders($tokenB))
            ->deleteJson("/api/v1/cart/items/{$itemId}")->assertUnprocessable();

        // Customer khác cũng không chạm được item của guest A.
        $this->flushHeaders();
        $customer = $this->customerToken();
        $this->withHeaders($this->auth($customer))
            ->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => 2])->assertUnprocessable();
        $this->withHeaders($this->auth($customer))->getJson('/api/v1/cart')
            ->assertOk()->assertJsonPath('data.is_guest', false)->assertJsonPath('data.item_count', 0);
    }

    public function test_add_rejects_out_of_stock_inactive_draft_and_over_stock(): void
    {
        $token = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $h = $this->guestHeaders($token);

        $out = $this->variant(stock: 0);
        $this->withHeaders($h)->postJson('/api/v1/cart/items', ['product_variant_id' => $out->id, 'quantity' => 1])
            ->assertUnprocessable()->assertJsonPath('success', false);

        $inactive = $this->variant(stock: 5, variantAttrs: ['status' => 'inactive']);
        $this->withHeaders($h)->postJson('/api/v1/cart/items', ['product_variant_id' => $inactive->id, 'quantity' => 1])
            ->assertUnprocessable();

        $draft = $this->variant(stock: 5, productAttrs: ['status' => 'draft']);
        $this->withHeaders($h)->postJson('/api/v1/cart/items', ['product_variant_id' => $draft->id, 'quantity' => 1])
            ->assertUnprocessable();

        $low = $this->variant(stock: 2);
        $this->withHeaders($h)->postJson('/api/v1/cart/items', ['product_variant_id' => $low->id, 'quantity' => 3])
            ->assertUnprocessable();
        $this->withHeaders($h)->postJson('/api/v1/cart/items', ['product_variant_id' => 999999, 'quantity' => 1])
            ->assertUnprocessable();
        $this->withHeaders($h)->postJson('/api/v1/cart/items', ['quantity' => 1])->assertUnprocessable();
    }

    public function test_change_variant_same_product_merges_and_price_freshness(): void
    {
        $product = Product::factory()->create(['status' => 'active', 'published_at' => now()->subDay(), 'price' => 500000]);
        $colorA = Color::factory()->create();
        $colorB = Color::factory()->create();
        $size = Size::factory()->create();
        $mk = function ($color, $price) use ($product, $size) {
            $v = ProductVariant::factory()->create([
                'product_id' => $product->id, 'color_id' => $color->id, 'size_id' => $size->id,
                'status' => 'active', 'price' => $price,
            ]);
            Inventory::factory()->create(['product_variant_id' => $v->id, 'warehouse_id' => $this->warehouse->id,
                'quantity_on_hand' => 10, 'quantity_reserved' => 0]);

            return $v;
        };
        $vA = $mk($colorA, 500000);
        $vB = $mk($colorB, 700000);
        $other = $this->variant();

        $token = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $h = $this->guestHeaders($token);
        $itemA = $this->withHeaders($h)->postJson('/api/v1/cart/items', ['product_variant_id' => $vA->id, 'quantity' => 1])
            ->json('data.items.0.id');
        $this->withHeaders($h)->postJson('/api/v1/cart/items', ['product_variant_id' => $vB->id, 'quantity' => 2])->assertOk();

        // Đổi A -> B: gộp thành một dòng 3 chiếc, giá theo variant B.
        $this->withHeaders($h)->patchJson("/api/v1/cart/items/{$itemA}", ['product_variant_id' => $vB->id])
            ->assertOk()->assertJsonPath('data.item_count', 1)
            ->assertJsonPath('data.total_quantity', 3)
            ->assertJsonPath('data.totals.subtotal', '2100000.00')
            ->assertJsonPath('data.totals.shipping_fee', '0.00');

        // Đổi sang variant của sản phẩm khác bị chặn.
        $itemId = $this->withHeaders($h)->getJson('/api/v1/cart')->json('data.items.0.id');
        $this->withHeaders($h)->patchJson("/api/v1/cart/items/{$itemId}", ['product_variant_id' => $other->id])
            ->assertUnprocessable();

        // Giá variant đổi sau khi thêm vào giỏ: tổng tính lại theo giá tươi + cờ price_changed.
        $vB->update(['price' => 800000]);
        $this->withHeaders($h)->getJson('/api/v1/cart')->assertOk()
            ->assertJsonPath('data.items.0.unit_price', '800000.00')
            ->assertJsonPath('data.items.0.price_changed', true)
            ->assertJsonPath('data.totals.subtotal', '2400000.00');
    }

    public function test_coupon_apply_remove_expired_limit_min_order_and_free_shipping(): void
    {
        $variant = $this->variant(stock: 10, price: 600000);
        Coupon::factory()->create(['code' => 'WELCOME10', 'discount_type' => 'percentage', 'discount_value' => 10,
            'min_order_amount' => 500000, 'max_discount_amount' => 200000]);
        Coupon::factory()->expired()->create(['code' => 'EXPIRED10']);
        Coupon::factory()->create(['code' => 'FULL10', 'usage_limit' => 1, 'used_count' => 1]);
        Coupon::factory()->freeShipping()->create(['code' => 'FREESHIP', 'min_order_amount' => 500000]);

        $token = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $h = $this->guestHeaders($token);
        $this->withHeaders($h)->postJson('/api/v1/cart/coupon', ['code' => 'WELCOME10'])->assertUnprocessable();

        $this->withHeaders($h)->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 2])->assertOk();
        $this->withHeaders($h)->postJson('/api/v1/cart/coupon', ['code' => 'welcome10'])->assertOk()
            ->assertJsonPath('data.coupon.code', 'WELCOME10')
            ->assertJsonPath('data.coupon.valid', true)
            ->assertJsonPath('data.totals.discount_total', '120000.00')
            ->assertJsonPath('data.totals.grand_total', '1115000.00');
        // Áp mã vào giỏ không ghi lượt sử dụng.
        $this->assertDatabaseCount('coupon_usages', 0);

        $this->withHeaders($h)->postJson('/api/v1/cart/coupon', ['code' => 'EXPIRED10'])->assertUnprocessable();
        $this->withHeaders($h)->postJson('/api/v1/cart/coupon', ['code' => 'FULL10'])->assertUnprocessable();
        $this->withHeaders($h)->postJson('/api/v1/cart/coupon', ['code' => 'VELNORA10'])->assertUnprocessable();

        $this->withHeaders($h)->deleteJson('/api/v1/cart/coupon')->assertOk()
            ->assertJsonPath('data.coupon', null)
            ->assertJsonPath('data.totals.discount_total', '0.00');

        $this->withHeaders($h)->postJson('/api/v1/cart/coupon', ['code' => 'FREESHIP'])->assertOk()
            ->assertJsonPath('data.totals.shipping_fee', '0.00')
            ->assertJsonPath('data.totals.shipping_discount', '35000.00')
            ->assertJsonPath('data.totals.grand_total', '1200000.00');
    }

    public function test_coupon_per_user_limit_for_customer(): void
    {
        $variant = $this->variant(stock: 10, price: 600000);
        $coupon = Coupon::factory()->create(['code' => 'ONCE10', 'min_order_amount' => null, 'usage_limit_per_user' => 1]);
        [$user, $token] = $this->userWithPermissions([]);
        $order = \App\Models\Order::factory()->create(['user_id' => $user->id]);
        CouponUsage::factory()->create(['coupon_id' => $coupon->id, 'order_id' => $order->id, 'user_id' => $user->id]);

        $this->withHeaders($this->auth($token))
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 1])->assertOk();
        $this->withHeaders($this->auth($token))
            ->postJson('/api/v1/cart/coupon', ['code' => 'ONCE10'])->assertUnprocessable();
    }

    public function test_merge_guest_cart_on_login_and_via_endpoint_capped_by_stock(): void
    {
        $variant = $this->variant(stock: 3, price: 400000);
        $other = $this->variant(stock: 10, price: 300000);
        $user = User::factory()->customer()->create([
            'email' => 'merge@example.com', 'password' => Hash::make('password123'), 'status' => 'active',
        ]);
        // Giỏ customer đã có 2 chiếc variant; giỏ guest có 2 chiếc cùng variant + 1 other.
        $customerCart = Cart::factory()->create(['user_id' => $user->id, 'session_id' => null]);
        $customerCart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 2, 'unit_price' => 400000]);

        $guestToken = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $h = $this->guestHeaders($guestToken);
        $this->withHeaders($h)->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 2])->assertOk();
        $this->withHeaders($h)->postJson('/api/v1/cart/items', ['product_variant_id' => $other->id, 'quantity' => 1])->assertOk();

        // Merge qua login: 2+2 bị cắt còn 3 theo tồn, other chuyển sang.
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'merge@example.com', 'password' => 'password123', 'guest_token' => $guestToken,
        ])->assertOk()
            ->assertJsonPath('data.cart.item_count', 2)
            ->assertJsonPath('data.cart.total_quantity', 4)
            ->assertJsonPath('data.cart.merge.merged_lines', 2);
        $this->assertNotEmpty($login->json('data.cart.merge.capped'));
        $this->assertDatabaseHas('carts', ['status' => 'merged']);

        // Guest token cũ không còn giỏ active: GET tạo giỏ guest mới trống.
        $this->withHeaders($h)->getJson('/api/v1/cart')->assertOk()
            ->assertJsonPath('data.item_count', 0);

        // Merge endpoint yêu cầu đăng nhập.
        $this->flushHeaders();
        $this->postJson('/api/v1/cart/merge', ['guest_token' => 'x'])->assertUnauthorized();
    }

    public function test_expired_guest_cart_is_replaced(): void
    {
        $variant = $this->variant();
        $token = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $this->withHeaders($this->guestHeaders($token))
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 1])->assertOk();
        Cart::query()->where('session_id', hash('sha256', $token))
            ->update(['expires_at' => now()->subMinute()]);

        $response = $this->withHeaders($this->guestHeaders($token))->getJson('/api/v1/cart')->assertOk()
            ->assertJsonPath('data.item_count', 0);
        $this->assertNotEmpty($response->json('data.guest_token'));
        $this->assertDatabaseHas('carts', ['status' => 'expired']);
    }
}
