<?php

namespace Tests\Feature\Database;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Services\PaymentService;
use Database\Seeders\CouponSeeder;
use DomainException;
use Illuminate\Database\QueryException;

class PaymentCouponTest extends DatabaseTestCase
{
    public function test_duplicate_gateway_webhook_is_idempotent(): void
    {
        ['variant' => $variant] = $this->sellableVariant(stock: 10, variantPrice: 1000000);
        $method = $this->makePaymentMethod('card_gateway', gateway: 'test_gateway');
        $order = $this->placeOrder($variant, 1, ['payment_method_id' => $method->id]);
        $payment = Payment::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('1035000.00', $payment->amount);

        $service = app(PaymentService::class);
        $first = $service->recordGatewayTransaction(
            $payment, 'test_gateway', 'TXN-2026-0001', $payment->amount, 'success', 'payment',
            ['card_number' => '4111111111111111', 'cvv' => '123', 'bank' => 'VCB']
        );
        // Webhook gửi lại y hệt (cổng retry): trả bản ghi cũ, không ghi trùng.
        $second = $service->recordGatewayTransaction(
            $payment, 'test_gateway', 'TXN-2026-0001', $payment->amount, 'success'
        );

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, PaymentTransaction::count());
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertSame('test_gateway', $payment->gateway);
        $this->assertSame('TXN-2026-0001', $payment->gateway_transaction_id);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('paid', $order->fresh()->payment_status);

        // Payload lưu trữ đã lọc dữ liệu thẻ.
        $payload = PaymentTransaction::firstOrFail()->raw_payload;
        $this->assertArrayNotHasKey('card_number', $payload);
        $this->assertArrayNotHasKey('cvv', $payload);
        $this->assertSame('VCB', $payload['bank']);
    }

    public function test_direct_duplicate_gateway_transaction_insert_is_rejected(): void
    {
        ['variant' => $variant] = $this->sellableVariant(stock: 10);
        $method = $this->makePaymentMethod('card_gateway', gateway: 'test_gateway');
        $order = $this->placeOrder($variant, 1, ['payment_method_id' => $method->id]);
        $payment = Payment::where('order_id', $order->id)->firstOrFail();

        app(PaymentService::class)->recordGatewayTransaction(
            $payment, 'test_gateway', 'TXN-DUP-1', $payment->amount, 'success'
        );

        $this->expectException(QueryException::class);
        PaymentTransaction::create([
            'payment_id' => $payment->id,
            'gateway' => 'test_gateway',
            'gateway_transaction_id' => 'TXN-DUP-1',
            'transaction_type' => 'payment',
            'status' => 'success',
            'amount' => $payment->amount,
            'currency' => 'VND',
        ]);
    }

    public function test_gateway_amount_mismatch_is_rejected(): void
    {
        ['variant' => $variant] = $this->sellableVariant(stock: 10);
        $method = $this->makePaymentMethod('card_gateway', gateway: 'test_gateway');
        $order = $this->placeOrder($variant, 1, ['payment_method_id' => $method->id]);
        $payment = Payment::where('order_id', $order->id)->firstOrFail();

        try {
            app(PaymentService::class)->recordGatewayTransaction(
                $payment, 'test_gateway', 'TXN-WRONG-AMOUNT', '1000', 'success'
            );
            $this->fail('Số tiền không khớp phải bị chặn');
        } catch (DomainException) {
            $this->assertSame(0, PaymentTransaction::count());
            $this->assertSame('pending', $payment->fresh()->status);
            $this->assertSame('unpaid', $order->fresh()->payment_status);
        }
    }

    public function test_welcome10_coupon_applies_ten_percent_and_records_usage(): void
    {
        $this->seed(CouponSeeder::class);
        ['variant' => $variant] = $this->sellableVariant(stock: 10, variantPrice: 1000000);

        $order = $this->placeOrder($variant, 2, ['coupon_code' => 'WELCOME10']);

        // Subtotal 2.000.000 − 10% (200.000) + ship 35.000 = 1.835.000.
        $this->assertSame('2000000.00', $order->subtotal);
        $this->assertSame('200000.00', $order->discount_total);
        $this->assertSame('1835000.00', $order->grand_total);
        $this->assertSame('WELCOME10', $order->coupon_code_snapshot);

        $coupon = Coupon::where('code', 'WELCOME10')->firstOrFail();
        $this->assertSame(1, $coupon->used_count);
        $usage = CouponUsage::where('coupon_id', $coupon->id)->firstOrFail();
        $this->assertSame($order->id, $usage->order_id);
        $this->assertSame('200000.00', $usage->discount_amount);
    }

    public function test_coupon_usage_limit_blocks_further_orders(): void
    {
        $this->seed(CouponSeeder::class);
        Coupon::where('code', 'WELCOME10')->update(['usage_limit' => 1]);
        ['warehouse' => $warehouse, 'variant' => $variant] = $this->sellableVariant(stock: 10);

        $this->placeOrder($variant, 1, ['coupon_code' => 'WELCOME10']);
        $reservedAfterFirst = $this->freshInventory($variant, $warehouse)->quantity_reserved;

        try {
            $this->placeOrder($variant, 1, ['coupon_code' => 'WELCOME10']);
            $this->fail('Vượt usage_limit phải bị chặn');
        } catch (DomainException) {
            $this->assertSame(1, Order::count());
            $this->assertSame(1, Coupon::where('code', 'WELCOME10')->value('used_count'));
            $this->assertSame(1, CouponUsage::count());
            $this->assertSame(
                $reservedAfterFirst,
                $this->freshInventory($variant, $warehouse)->quantity_reserved,
                'Đơn bị chặn không giữ thêm tồn kho'
            );
        }
    }

    public function test_cancelling_coupon_order_returns_the_usage(): void
    {
        $this->seed(CouponSeeder::class);
        ['variant' => $variant] = $this->sellableVariant(stock: 10);
        $order = $this->placeOrder($variant, 1, ['coupon_code' => 'WELCOME10']);
        $this->assertSame(1, Coupon::where('code', 'WELCOME10')->value('used_count'));

        app(\App\Services\OrderService::class)->cancelOrder($order);

        $this->assertSame(0, Coupon::where('code', 'WELCOME10')->value('used_count'));
        $this->assertSame(0, CouponUsage::count());
    }
}
