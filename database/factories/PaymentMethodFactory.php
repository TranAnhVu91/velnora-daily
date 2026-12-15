<?php
namespace Database\Factories;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<PaymentMethod> */
class PaymentMethodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'method-'.Str::lower(Str::random(8)),
            'name' => 'Phương thức thanh toán mẫu',
            'description' => 'Dự kiến — chưa tích hợp thật.',
            'gateway' => null, 'is_active' => true, 'sort_order' => 1, 'config' => null,
        ];
    }
    public function cod(): static
    {
        return $this->state(fn () => ['code' => 'cod-'.Str::lower(Str::random(6)), 'name' => 'Thanh toán khi nhận hàng (COD)', 'gateway' => null]);
    }
    public function bankTransfer(): static
    {
        return $this->state(fn () => ['code' => 'bank-transfer-'.Str::lower(Str::random(6)), 'name' => 'Chuyển khoản ngân hàng (dự kiến)', 'gateway' => 'bank_transfer']);
    }
    public function card(): static
    {
        return $this->state(fn () => ['code' => 'card-'.Str::lower(Str::random(6)), 'name' => 'Thẻ ngân hàng (dự kiến)', 'gateway' => 'card_gateway']);
    }
    public function onlineGateway(): static
    {
        return $this->state(fn () => ['code' => 'online-'.Str::lower(Str::random(6)), 'name' => 'Cổng thanh toán trực tuyến (dự kiến)', 'gateway' => 'online_gateway']);
    }
    public function inactive(): static { return $this->state(fn () => ['is_active' => false]); }
}
