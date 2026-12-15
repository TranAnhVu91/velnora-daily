<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<ProductReview> */
class ProductReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(), 'user_id' => User::factory(), 'order_item_id' => null,
            'rating' => fake()->numberBetween(3, 5),
            'title' => fake()->randomElement(['Chất vải đẹp, phom chuẩn', 'Mặc rất thoải mái', 'Màu sắc thanh lịch', 'Đáng tiền']),
            'content' => 'Sản phẩm đúng mô tả, chất liệu dễ chịu, đường may chỉn chu. Tôi sẽ tiếp tục ủng hộ VELNORA DAILY.',
            'status' => 'approved', 'is_verified_purchase' => false,
        ];
    }
    public function pending(): static { return $this->state(fn () => ['status' => 'pending']); }
    public function rejected(): static { return $this->state(fn () => ['status' => 'rejected']); }
    /**
     * Đánh giá đã xác thực: gắn order_item của đúng khách và đúng sản phẩm
     * (tự tạo đơn đã giao nếu chưa được truyền order_item_id).
     */
    public function verifiedPurchase(): static
    {
        return $this->state(fn () => ['is_verified_purchase' => true])
            ->afterCreating(function (ProductReview $review) {
                if ($review->order_item_id) { return; }
                $variant = ProductVariant::where('product_id', $review->product_id)->first()
                    ?? ProductVariant::factory()->create(['product_id' => $review->product_id]);
                $user = User::findOrFail($review->user_id);
                $order = Order::factory()->delivered()->create([
                    'user_id' => $user->id, 'customer_name' => $user->name,
                    'customer_email' => $user->email, 'customer_phone' => $user->phone ?? '0900000000',
                ]);
                $item = OrderItem::factory()->create([
                    'order_id' => $order->id, 'product_id' => $review->product_id,
                    'product_variant_id' => $variant->id,
                ]);
                $review->forceFill(['order_item_id' => $item->id])->save();
            });
    }
}
