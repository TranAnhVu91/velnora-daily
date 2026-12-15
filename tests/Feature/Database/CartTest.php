<?php

namespace Tests\Feature\Database;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

class CartTest extends DatabaseTestCase
{
    /** Logic thêm vào giỏ hiện có ở tầng model: updateOrCreate theo (cart, variant). */
    private function addToCart(Cart $cart, $variant, int $quantity = 1): CartItem
    {
        $existing = CartItem::where('cart_id', $cart->id)
            ->where('product_variant_id', $variant->id)
            ->first();

        return CartItem::updateOrCreate(
            ['cart_id' => $cart->id, 'product_variant_id' => $variant->id],
            [
                'quantity' => ($existing?->quantity ?? 0) + $quantity,
                'unit_price' => $variant->effectivePrice(),
            ]
        );
    }

    public function test_adding_same_variant_twice_merges_into_one_line(): void
    {
        ['variant' => $variant] = $this->sellableVariant();
        $cart = Cart::create(['session_id' => 'guest-session-1', 'status' => 'active']);

        $this->addToCart($cart, $variant, 1);
        $this->addToCart($cart, $variant, 2);

        $this->assertSame(1, $cart->items()->count());
        $item = $cart->items()->first();
        $this->assertSame(3, $item->quantity);
        $this->assertSame($variant->id, $item->variant->id);
        $this->assertSame($variant->product_id, $item->variant->product->id);
    }

    public function test_cart_item_is_attached_to_variant_not_product(): void
    {
        $this->assertTrue(Schema::hasColumn('cart_items', 'product_variant_id'));
        $this->assertFalse(Schema::hasColumn('cart_items', 'product_id'));
    }

    public function test_direct_duplicate_cart_variant_line_is_rejected(): void
    {
        ['variant' => $variant] = $this->sellableVariant();
        $cart = Cart::create(['session_id' => 'guest-session-2', 'status' => 'active']);
        $this->addToCart($cart, $variant, 1);

        $this->expectException(QueryException::class);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price' => 1000000,
        ]);
    }

    public function test_different_variants_are_separate_cart_lines(): void
    {
        $warehouse = $this->makeWarehouse();
        $product = $this->makeProduct();
        $color = $this->makeColor();
        $vS = $this->makeVariant($product, $color, $this->makeSize('S'));
        $vM = $this->makeVariant($product, $color, $this->makeSize('M'));
        $this->stock($vS, $warehouse, 5);
        $this->stock($vM, $warehouse, 5);

        $cart = Cart::create(['session_id' => 'guest-session-3', 'status' => 'active']);
        $this->addToCart($cart, $vS, 1);
        $this->addToCart($cart, $vM, 1);

        $this->assertSame(2, $cart->items()->count());
    }
}
