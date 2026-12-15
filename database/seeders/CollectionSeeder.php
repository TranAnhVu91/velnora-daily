<?php

namespace Database\Seeders;

use App\Models\Collection;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Đúng 4 bộ sưu tập thương hiệu VELNORA DAILY đã chốt; sản phẩm gắn qua
 * pivot ở ProductSeeder.
 *
 * Chuyển đổi database dev cũ (5 collections seed trước 14/12/2026):
 * pivot của 4 collection cũ được ánh xạ sang collection thương hiệu tương
 * ứng, collection "Bộ Sưu Tập Mới" bị gỡ (New Arrivals nay lấy theo
 * published_at), rồi 5 collection cũ bị xóa hẳn. Chỉ chạm đúng 5 slug cũ
 * đã biết — không xóa sản phẩm/đơn/giỏ, không đụng collection do người
 * dùng tự tạo. Chạy lại không trùng, không phá dữ liệu giao dịch.
 */
class CollectionSeeder extends Seeder
{
    use GuardsSampleData;

    /** slug cũ => slug thương hiệu (null = gỡ bỏ, không ánh xạ). */
    private const LEGACY_MAP = [
        'essentials-collection' => 'everyday-essentials',
        'office-wear' => 'minimalist-office',
        'weekend-style' => 'casual-elegance',
        'timeless-elegance' => 'timeless-collection',
        'bo-suu-tap-moi' => null,
    ];

    public function run(): void
    {
        $this->guardSampleData();

        $collections = [
            ['Everyday Essentials', 'everyday-essentials', 'Thiết yếu mỗi ngày — những món nền tảng dễ mặc, dễ phối cho mọi ngày.', '/assets/col-essentials.jpg'],
            ['Minimalist Office', 'minimalist-office', 'Công sở tối giản — trang phục chỉn chu, sang trọng không phô trương cho ngày làm việc.', '/assets/col-everyday.jpg'],
            ['Casual Elegance', 'casual-elegance', 'Thanh lịch thường ngày — nhẹ nhàng, thoải mái mà vẫn thanh lịch cho những ngày thư thả.', '/assets/editorial.jpg'],
            ['Timeless Collection', 'timeless-collection', 'Vượt thời gian — vẻ thanh lịch bền vững với phom dáng kinh điển.', '/assets/col-timeless.jpg'],
        ];

        DB::transaction(function () use ($collections) {
            $ids = [];
            foreach ($collections as $i => [$name, $slug, $description, $image]) {
                $collection = Collection::withTrashed()->updateOrCreate(['slug' => $slug], [
                    'name' => $name, 'description' => $description, 'image_path' => $image,
                    'status' => 'active', 'sort_order' => $i + 1,
                    'starts_at' => '2026-12-01 00:00:00', 'ends_at' => null,
                    'meta_title' => $name.' | VELNORA DAILY', 'meta_description' => $description,
                ]);
                if ($collection->trashed()) {
                    $collection->restore();
                }
                $ids[$slug] = $collection->id;
            }

            // Ánh xạ pivot collection cũ -> thương hiệu, rồi xóa collection cũ.
            foreach (self::LEGACY_MAP as $legacySlug => $brandSlug) {
                $legacy = Collection::withTrashed()->where('slug', $legacySlug)->first();
                if (! $legacy) {
                    continue;
                }
                if ($brandSlug !== null) {
                    $rows = DB::table('collection_products')
                        ->where('collection_id', $legacy->id)
                        ->get(['product_id', 'sort_order'])
                        ->map(fn ($row) => [
                            'collection_id' => $ids[$brandSlug],
                            'product_id' => $row->product_id,
                            'sort_order' => $row->sort_order,
                        ])->all();
                    if ($rows) {
                        DB::table('collection_products')->insertOrIgnore($rows);
                    }
                }
                DB::table('collection_products')->where('collection_id', $legacy->id)->delete();
                $legacy->forceDelete();
            }
        });
    }
}
