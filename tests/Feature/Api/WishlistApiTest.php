<?php

namespace Tests\Feature\Api;

use App\Models\Cart;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Wishlist;
use Illuminate\Support\Facades\Hash;

class WishlistApiTest extends ApiTestCase
{
    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        $this->warehouse = Warehouse::factory()->create();
    }

    private function product(int $stock = 10, array $productAttrs = []): Product
    {
        $product = Product::factory()->create(array_merge([
            'status' => 'active', 'published_at' => now()->subDay(), 'price' => 600000,
        ], $productAttrs));
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id, 'status' => 'active', 'price' => 600000,
        ]);
        Inventory::factory()->create([
            'product_variant_id' => $variant->id, 'warehouse_id' => $this->warehouse->id,
            'quantity_on_hand' => $stock, 'quantity_reserved' => 0,
        ]);

        return $product->fresh();
    }

    private function guestToken(): string
    {
        $this->defaultHeaders = []; // bỏ Authorization/guest token của request trước
        $token = $this->getJson('/api/v1/wishlist')->assertOk()
            ->assertJsonPath('data.is_guest', true)
            ->assertJsonPath('data.item_count', 0)
            ->json('data.guest_token');
        $this->assertNotEmpty($token);

        return $token;
    }

    private function guest(string $token): array
    {
        return ['X-Guest-Token' => $token];
    }

    public function test_guest_add_idempotent_remove_clear_and_shared_token_with_cart(): void
    {
        $a = $this->product();
        $b = $this->product();
        $token = $this->guestToken();

        // Token wishlist cấp kèm giỏ guest cùng token: Cart API tái sử dụng, không cấp token khác.
        $cart = $this->withHeaders($this->guest($token))->getJson('/api/v1/cart')->assertOk();
        $this->assertNull($cart->json('data.guest_token'));
        $this->assertSame(1, Cart::where('session_id', hash('sha256', $token))->count());

        $this->withHeaders($this->guest($token))->postJson('/api/v1/wishlist/items', ['product_id' => $a->id])
            ->assertOk()->assertJsonPath('data.item_count', 1)
            ->assertJsonPath('data.items.0.product_id', $a->id)
            ->assertJsonPath('data.items.0.in_stock', true);
        // Thêm trùng: idempotent, vẫn 1 dòng.
        $this->withHeaders($this->guest($token))->postJson('/api/v1/wishlist/items', ['product_id' => $a->id])
            ->assertOk()->assertJsonPath('data.item_count', 1);
        $this->withHeaders($this->guest($token))->postJson('/api/v1/wishlist/items', ['product_id' => $b->id])
            ->assertOk()->assertJsonPath('data.item_count', 2);

        // Kiểm tra nhiều sản phẩm cùng lúc cho trạng thái tim.
        $this->withHeaders($this->guest($token))->postJson('/api/v1/wishlist/check', [
            'product_ids' => [$a->id, $b->id, 999999],
        ])->assertOk()->assertJsonPath('data.wishlist_product_ids', fn ($ids) => count($ids) === 2);

        // Reload: chỉ mang token vẫn giữ wishlist; DB chỉ lưu bản băm.
        $this->withHeaders($this->guest($token))->getJson('/api/v1/wishlist')
            ->assertOk()->assertJsonPath('data.item_count', 2);
        $this->assertDatabaseHas('wishlists', ['session_id' => hash('sha256', $token), 'user_id' => null]);
        $this->assertDatabaseMissing('wishlists', ['session_id' => $token]);

        $this->withHeaders($this->guest($token))->deleteJson("/api/v1/wishlist/items/{$a->id}")
            ->assertOk()->assertJsonPath('data.item_count', 1);
        $this->withHeaders($this->guest($token))->deleteJson('/api/v1/wishlist')
            ->assertOk()->assertJsonPath('data.item_count', 0);
    }

    public function test_cart_guest_token_binds_wishlist_without_new_token(): void
    {
        $product = $this->product();
        // Giỏ tạo trước: token từ Cart dùng luôn cho Wishlist.
        $token = $this->getJson('/api/v1/cart')->assertOk()->json('data.guest_token');
        $this->assertNotEmpty($token);

        $res = $this->withHeaders($this->guest($token))->postJson('/api/v1/wishlist/items', ['product_id' => $product->id])
            ->assertOk()->assertJsonPath('data.item_count', 1);
        $this->assertNull($res->json('data.guest_token'));
        $this->assertSame(hash('sha256', $token), Wishlist::first()->session_id);
    }

    public function test_idor_guest_and_customer_cannot_touch_others_wishlist(): void
    {
        $product = $this->product();
        $tokenA = $this->guestToken();
        $tokenB = $this->guestToken();
        $this->withHeaders($this->guest($tokenA))->postJson('/api/v1/wishlist/items', ['product_id' => $product->id])->assertOk();

        // Guest B không thấy và không xóa được mục của guest A.
        $this->withHeaders($this->guest($tokenB))->getJson('/api/v1/wishlist')
            ->assertOk()->assertJsonPath('data.item_count', 0);
        $this->withHeaders($this->guest($tokenB))->deleteJson("/api/v1/wishlist/items/{$product->id}")
            ->assertStatus(422);
        $this->withHeaders($this->guest($tokenA))->getJson('/api/v1/wishlist')
            ->assertOk()->assertJsonPath('data.item_count', 1);

        // Customer riêng; token guest không đọc được wishlist customer và ngược lại.
        $customer = User::factory()->customer()->create();
        $auth = $this->auth($customer->createToken('test')->plainTextToken);
        $this->withHeaders($auth)->postJson('/api/v1/wishlist/items', ['product_id' => $product->id])
            ->assertOk()->assertJsonPath('data.is_guest', false)->assertJsonPath('data.item_count', 1);
        $other = User::factory()->customer()->create();
        $this->withHeaders($this->auth($other->createToken('test')->plainTextToken))
            ->getJson('/api/v1/wishlist')->assertOk()->assertJsonPath('data.item_count', 0);
        $this->withHeaders($this->auth($other->createToken('test')->plainTextToken))
            ->deleteJson("/api/v1/wishlist/items/{$product->id}")->assertStatus(422);
    }

    public function test_draft_cannot_be_added_but_existing_item_shows_status_when_unpublished_or_out_of_stock(): void
    {
        $draft = $this->product(productAttrs: ['status' => 'draft']);
        $token = $this->guestToken();
        $this->withHeaders($this->guest($token))->postJson('/api/v1/wishlist/items', ['product_id' => $draft->id])
            ->assertStatus(422)->assertJsonValidationErrors('product_id');
        $this->withHeaders($this->guest($token))->postJson('/api/v1/wishlist/items', ['product_id' => 999999])
            ->assertStatus(422);

        $product = $this->product(stock: 0);
        $this->withHeaders($this->guest($token))->postJson('/api/v1/wishlist/items', ['product_id' => $product->id])
            ->assertOk()
            ->assertJsonPath('data.items.0.in_stock', false)
            ->assertJsonPath('data.items.0.issue', 'Đã hết hàng.');

        // Sản phẩm bị gỡ bán sau khi đã lưu: vẫn hiển thị, không tự xóa.
        $product->update(['status' => 'draft']);
        $this->withHeaders($this->guest($token))->getJson('/api/v1/wishlist')
            ->assertOk()->assertJsonPath('data.item_count', 1)
            ->assertJsonPath('data.items.0.is_published', false)
            ->assertJsonPath('data.items.0.issue', 'Sản phẩm đã ngừng kinh doanh.');
    }

    public function test_merge_on_login_and_register_without_duplicates(): void
    {
        $a = $this->product();
        $b = $this->product();
        $user = User::factory()->customer()->create([
            'email' => 'wish@example.com', 'password' => Hash::make('password123'),
        ]);
        // Customer đã có sẵn A trong wishlist.
        $this->withHeaders($this->auth($user->createToken('test')->plainTextToken))
            ->postJson('/api/v1/wishlist/items', ['product_id' => $a->id])->assertOk();

        $token = $this->guestToken();
        foreach ([$a, $b] as $p) {
            $this->withHeaders($this->guest($token))->postJson('/api/v1/wishlist/items', ['product_id' => $p->id])->assertOk();
        }

        $login = $this->postJson('/api/v1/auth/login', [
            'login' => 'wish@example.com', 'password' => 'password123', 'guest_token' => $token,
        ])->assertOk();
        $this->assertSame(1, $login->json('data.wishlist.merge.merged_items'));
        $this->assertSame(2, $login->json('data.wishlist.item_count'));
        // Wishlist guest đã bị xóa sau merge.
        $this->assertDatabaseMissing('wishlists', ['session_id' => hash('sha256', $token)]);

        // Đăng ký mới cũng gộp wishlist guest.
        $token2 = $this->guestToken();
        $this->withHeaders($this->guest($token2))->postJson('/api/v1/wishlist/items', ['product_id' => $b->id])->assertOk();
        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'Nguyễn Văn Wish', 'email' => 'wish2@example.com', 'phone' => '0901234567',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'terms' => true, 'guest_token' => $token2,
        ])->assertCreated();
        $this->assertSame(1, $register->json('data.wishlist.merge.merged_items'));
        $this->assertSame([$b->id], $register->json('data.wishlist.product_ids'));
    }

    public function test_expired_guest_wishlist_is_recreated_and_merge_endpoint_requires_auth(): void
    {
        $product = $this->product();
        $token = $this->guestToken();
        $this->withHeaders($this->guest($token))->postJson('/api/v1/wishlist/items', ['product_id' => $product->id])->assertOk();
        Wishlist::where('session_id', hash('sha256', $token))->update(['expires_at' => now()->subDay()]);

        // Hết hạn nhưng giỏ guest cùng token còn active: tạo wishlist mới trống, cùng token.
        $this->withHeaders($this->guest($token))->getJson('/api/v1/wishlist')
            ->assertOk()->assertJsonPath('data.item_count', 0);

        $this->postJson('/api/v1/wishlist/merge', ['guest_token' => $token])->assertUnauthorized();
    }
}
