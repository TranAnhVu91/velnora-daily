<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;

/**
 * Seed toàn bộ dữ liệu mẫu VELNORA DAILY theo thứ tự phụ thuộc khóa ngoại.
 *
 * Idempotent: chạy db:seed lần hai không trùng dữ liệu, không tạo thêm
 * và không ghi đè giao dịch/mật khẩu admin. Chặn trên production
 * (xem GuardsSampleData). Không tự truncate/migrate:fresh.
 *
 * Số lượng chính xác sau migrate:fresh --seed trên DB dev sạch:
 * 1 Super Admin + 20 khách, 10 danh mục, 3 thương hiệu, 10 màu,
 * 5 size, 4 bộ sưu tập thương hiệu, 30 sản phẩm, 10 đơn, 4 phương thức thanh toán,
 * 3 phương thức vận chuyển, 5 mã giảm giá, 4 banner, 5 trang.
 * Chi tiết: docs/database/08-seeders-testing.md.
 */
class DatabaseSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $this->call([
            RolePermissionSeeder::class,
            AdminSeeder::class,
            CustomerSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            ColorSeeder::class,
            SizeSeeder::class,
            CollectionSeeder::class,
            WarehouseSeeder::class,
            PaymentShippingSeeder::class,
            CouponSeeder::class,
            ProductSeeder::class,
            InventorySeeder::class,
            BannerSeeder::class,
            PageSeeder::class,
            NewsletterSeeder::class,
            SettingSeeder::class,
            OrderSeeder::class,
            CartSeeder::class,
            WishlistSeeder::class,
            ProductReviewSeeder::class,
        ]);
    }
}
