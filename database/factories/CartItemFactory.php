<?php
namespace Database\Factories;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<CartItem> */
class CartItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cart_id' => Cart::factory(), 'product_variant_id' => ProductVariant::factory(),
            'quantity' => 1, 'unit_price' => 0,
        ];
    }
    public function configure(): static
    {
        return $this->afterMaking(function (CartItem $item) {
            if ((float) $item->unit_price <= 0 && $item->product_variant_id) {
                $variant = ProductVariant::with('product')->find($item->product_variant_id);
                if ($variant) { $item->unit_price = $variant->effectivePrice(); }
            }
        });
    }
}
