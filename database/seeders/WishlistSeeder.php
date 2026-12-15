<?php
namespace Database\Seeders;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Danh sách yêu thích mẫu cho 10 khách đầu: mỗi khách 3 sản phẩm,
 * gắn biến thể cụ thể và product_id khớp biến thể, không trùng.
 * Điều kiện tiên quyết: CustomerSeeder + ProductSeeder.
 */
class WishlistSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $skus = [
            'VDN-P01-BEI-M', 'VDN-P02-BEI-M', 'VDN-P06-WHT-M', 'VDN-P08-BLK-M',
            'VDN-P11-IVO-M', 'VDN-P13-IVO-M', 'VDN-P16-BEI-M', 'VDN-P19-CRM-M',
            'VDN-P21-BLK-M', 'VDN-P23-BLK-M', 'MST-P15-CRM-M', 'VDN-P27-CRM-S',
        ];

        DB::transaction(function () use ($skus) {
            for ($n = 1; $n <= 10; $n++) {
                $user = User::where('email', sprintf('khach%02d@example.com', $n))->first();
                if (! $user) {
                    throw new RuntimeException("Thiếu khách mẫu {$n}. Hãy chạy CustomerSeeder trước WishlistSeeder.");
                }
                $wishlist = Wishlist::firstOrCreate(['user_id' => $user->id, 'name' => 'default']);

                for ($k = 0; $k < 3; $k++) {
                    $sku = $skus[(($n - 1) * 3 + $k) % count($skus)];
                    $variant = ProductVariant::where('sku', $sku)->first();
                    if (! $variant) {
                        throw new RuntimeException("Thiếu biến thể {$sku}. Hãy chạy ProductSeeder trước WishlistSeeder.");
                    }
                    WishlistItem::firstOrCreate(
                        ['wishlist_id' => $wishlist->id, 'product_variant_id' => $variant->id],
                        ['product_id' => $variant->product_id]
                    );
                }
            }
        });
    }
}
