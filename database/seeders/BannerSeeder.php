<?php
namespace Database\Seeders;
use App\Models\Banner;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Đúng 4 banner trang chủ, ảnh asset thật trong public/assets. */
class BannerSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $banners = [
            ['New Arrivals', 'Thiết kế mới nhất — đẹp từ những điều giản đơn.', '/assets/hero-main.jpg', '/assets/hero.jpg', '#/collections'],
            ['Timeless Collection', 'Vẻ thanh lịch vượt thời gian.', '/assets/col-timeless.jpg', '/assets/col-timeless.jpg', '#/collections'],
            ['Summer Essentials', 'Món nền tảng nhẹ mát cho ngày hè.', '/assets/col-essentials.jpg', '/assets/col-essentials.jpg', '#/collections'],
            ['Best Sellers', 'Những thiết kế được yêu thích nhất.', '/assets/editorial.jpg', '/assets/editorial.jpg', '#/collections'],
        ];

        DB::transaction(function () use ($banners) {
            foreach ($banners as $i => [$title, $subtitle, $image, $mobile, $link]) {
                Banner::updateOrCreate(
                    ['position' => 'homepage_hero', 'title' => $title],
                    [
                        'subtitle' => $subtitle, 'image_path' => $image,
                        'mobile_image_path' => $mobile, 'link_url' => $link,
                        'status' => 'active', 'sort_order' => $i + 1,
                        'starts_at' => '2026-12-01 00:00:00', 'ends_at' => null,
                    ]
                );
            }
        });
    }
}
