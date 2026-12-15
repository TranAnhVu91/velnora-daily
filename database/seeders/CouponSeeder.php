<?php
namespace Database\Seeders;
use App\Models\Coupon;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Đúng 5 mã giảm giá mẫu: WELCOME10, NEWUSER50, FASHION15,
 * SUMMER20, FREESHIP (thay bộ mã cũ VELNORA10/WELCOME15/VELNORA200K).
 * used_count và thời hạn đã tạo không bị ghi đè khi seed lại.
 */
class CouponSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        // [code, tên, mô tả, loại, giá trị, đơn tối thiểu, giảm tối đa, giới hạn, giới hạn/khách, hết hạn]
        $coupons = [
            ['WELCOME10', 'Chào bạn mới giảm 10%', 'Giảm 10% cho đơn từ 500.000₫, tối đa 200.000₫.', 'percentage', 10, 500000, 200000, 1000, 1, '2027-06-30 23:59:59'],
            ['NEWUSER50', 'Khách mới giảm 50.000₫', 'Giảm 50.000₫ cho đơn từ 800.000₫.', 'fixed_amount', 50000, 800000, null, 500, 1, '2027-06-30 23:59:59'],
            ['FASHION15', 'Giảm 15% phong cách mới', 'Giảm 15% cho đơn từ 1.000.000₫, tối đa 400.000₫.', 'percentage', 15, 1000000, 400000, 300, 2, '2027-03-31 23:59:59'],
            ['SUMMER20', 'Hè thanh lịch giảm 20%', 'Giảm 20% cho đơn từ 1.500.000₫, tối đa 500.000₫.', 'percentage', 20, 1500000, 500000, 200, 1, '2027-08-31 23:59:59'],
            ['FREESHIP', 'Miễn phí giao hàng', 'Miễn phí giao hàng cho đơn từ 500.000₫.', 'free_shipping', 0, 500000, null, 1000, 3, '2027-06-30 23:59:59'],
        ];

        DB::transaction(function () use ($coupons) {
            foreach ($coupons as [$code, $name, $description, $type, $value, $min, $max, $limit, $perUser, $expires]) {
                $coupon = Coupon::firstOrCreate(['code' => $code], [
                    'name' => $name, 'description' => $description,
                    'discount_type' => $type, 'discount_value' => $value,
                    'min_order_amount' => $min, 'max_discount_amount' => $max,
                    'usage_limit' => $limit, 'usage_limit_per_user' => $perUser,
                    'status' => 'active',
                    'starts_at' => '2026-12-01 00:00:00', 'expires_at' => $expires,
                ]);
                // Đồng bộ mô tả/điều kiện nhưng giữ used_count + thời hạn gốc.
                $coupon->fill([
                    'name' => $name, 'description' => $description,
                    'discount_type' => $type, 'discount_value' => $value,
                    'min_order_amount' => $min, 'max_discount_amount' => $max,
                    'usage_limit' => $limit, 'usage_limit_per_user' => $perUser,
                    'status' => 'active',
                ])->save();
            }
        });
    }
}
