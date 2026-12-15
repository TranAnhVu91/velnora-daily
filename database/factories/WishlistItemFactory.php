<?php
namespace Database\Factories;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<WishlistItem> */
class WishlistItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wishlist_id' => Wishlist::factory(), 'product_id' => null,
            'product_variant_id' => ProductVariant::factory(),
        ];
    }
    public function configure(): static
    {
        return $this->afterMaking(function (WishlistItem $item) {
            if (! $item->product_id && $item->product_variant_id) {
                $item->product_id = ProductVariant::whereKey($item->product_variant_id)->value('product_id');
            }
        });
    }
    public function productOnly(): static
    {
        return $this->state(fn () => ['product_id' => Product::factory(), 'product_variant_id' => null]);
    }
}
