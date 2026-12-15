<?php
namespace Database\Factories;
use App\Models\ProductReview;
use App\Models\ProductReviewImage;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<ProductReviewImage> */
class ProductReviewImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_review_id' => ProductReview::factory(),
            'image_path' => fake()->randomElement(['/assets/p-shirt.jpg', '/assets/p-skirt.jpg', '/assets/editorial.jpg']),
            'sort_order' => 1,
        ];
    }
}
