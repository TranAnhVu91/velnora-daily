<?php
namespace Database\Seeders;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Giỏ hàng mẫu cho 6 khách đầu: mỗi giỏ 1–3 biến thể đang bán,
 * không trùng biến thể trong một giỏ, unit_price là giá tại thời điểm thêm.
 * Điều kiện tiên quyết: CustomerSeeder + ProductSeeder.
 */
class CartSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        // khách => [mã giảm trong giỏ, [[SKU, số lượng], ...]]
        $carts = [
            1 => ['WELCOME10', [['VDN-P02-BEI-M', 1], ['VDN-P27-CRM-S', 2]]],
            2 => [null, [['VDN-P16-BEI-M', 1], ['VDN-P21-BLK-M', 1]]],
            3 => ['FREESHIP', [['VDN-P13-IVO-M', 1]]],
            4 => [null, [['VDN-P01-BEI-M', 1], ['VDN-P07-TAU-M', 1], ['VDN-P11-IVO-M', 1]]],
            5 => [null, [['MST-P15-CRM-M', 2], ['VDN-P04-CRM-M', 1]]],
            6 => [null, [['VDN-P10-BEI-M', 1], ['VDN-P23-BLK-M', 1], ['VDN-P19-CRM-M', 1]]],
        ];

        DB::transaction(function () use ($carts) {
            foreach ($carts as $n => [$couponCode, $items]) {
                $user = User::where('email', sprintf('khach%02d@example.com', $n))->first();
                if (! $user) {
                    throw new RuntimeException("Thiếu khách mẫu {$n}. Hãy chạy CustomerSeeder trước CartSeeder.");
                }
                $cart = Cart::firstOrCreate(
                    ['user_id' => $user->id, 'status' => 'active'],
                    ['session_id' => 'seed-cart-'.$n, 'coupon_code' => $couponCode, 'expires_at' => '2026-12-31 23:59:59']
                );
                $cart->fill(['coupon_code' => $couponCode, 'expires_at' => '2026-12-31 23:59:59'])->save();

                foreach ($items as [$sku, $quantity]) {
                    $variant = ProductVariant::with('product')->where('sku', $sku)->first();
                    if (! $variant) {
                        throw new RuntimeException("Thiếu biến thể {$sku}. Hãy chạy ProductSeeder trước CartSeeder.");
                    }
                    CartItem::updateOrCreate(
                        ['cart_id' => $cart->id, 'product_variant_id' => $variant->id],
                        ['quantity' => $quantity, 'unit_price' => $variant->effectivePrice()]
                    );
                }
            }
        });
    }
}
