<?php
namespace Database\Seeders;
use App\Models\PaymentMethod;
use App\Models\ShippingMethod;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Đúng 4 phương thức thanh toán + 3 phương thức vận chuyển.
 * Tất cả đều là dự kiến — chưa tích hợp thật với cổng thanh toán
 * hay đơn vị vận chuyển nào; không lưu thông tin thẻ.
 */
class PaymentShippingSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $note = 'Dự kiến — chưa tích hợp thật, chờ phê duyệt trước khi vận hành.';

        $payments = [
            ['cod', 'Thanh toán khi nhận hàng (COD)', 'Khách thanh toán khi nhận hàng. '.$note, null],
            ['bank_transfer', 'Chuyển khoản ngân hàng', 'Khách chuyển khoản theo thông tin đơn hàng. '.$note.' Chưa có tài khoản nhận tiền chính thức.', 'bank_transfer'],
            ['card', 'Thẻ ngân hàng', 'Thanh toán bằng thẻ qua cổng thanh toán. '.$note.' Tuyệt đối không lưu số thẻ/CVV.', 'card_gateway'],
            ['online_gateway', 'Cổng thanh toán trực tuyến', 'Thanh toán qua cổng trực tuyến (ví điện tử/QR). '.$note.' Chưa chọn nhà cung cấp.', 'online_gateway'],
        ];

        // [code, tên, mô tả, phí, ngưỡng miễn phí, ngày min, ngày max]
        $shipping = [
            ['standard', 'Giao hàng tiêu chuẩn', 'Giao hàng tiêu chuẩn toàn quốc. '.$note, 35000, 1500000, 2, 4],
            ['express', 'Giao hàng nhanh', 'Giao hàng nhanh ưu tiên. '.$note, 60000, 2000000, 1, 2],
            ['economy', 'Giao hàng tiết kiệm', 'Giao hàng tiết kiệm, thời gian lâu hơn. '.$note, 25000, 1500000, 4, 6],
        ];

        DB::transaction(function () use ($payments, $shipping) {
            foreach ($payments as $i => [$code, $name, $description, $gateway]) {
                PaymentMethod::updateOrCreate(['code' => $code], [
                    'name' => $name, 'description' => $description, 'gateway' => $gateway,
                    'is_active' => true, 'sort_order' => $i + 1, 'config' => null,
                ]);
            }
            foreach ($shipping as $i => [$code, $name, $description, $fee, $threshold, $min, $max]) {
                ShippingMethod::updateOrCreate(['code' => $code], [
                    'name' => $name, 'description' => $description, 'carrier' => null,
                    'base_fee' => $fee, 'free_shipping_threshold' => $threshold,
                    'estimated_days_min' => $min, 'estimated_days_max' => $max,
                    'is_active' => true, 'sort_order' => $i + 1,
                ]);
            }
        });
    }
}
