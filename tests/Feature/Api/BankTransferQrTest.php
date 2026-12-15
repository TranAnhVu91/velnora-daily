<?php

namespace Tests\Feature\Api;

use App\Models\Inventory;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Str;

/**
 * Chuyển khoản VietQR VPBank: checkout methods trả thông tin ngân hàng công
 * khai; đơn bank_transfer kèm QR động đúng số tiền + mã đơn cho chủ đơn/guest
 * đúng liên hệ; COD không có QR; người khác không xem được.
 */
class BankTransferQrTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $warehouse = Warehouse::factory()->default()->create();
        ShippingMethod::factory()->create([
            'code' => 'standard', 'name' => 'Giao hàng tiêu chuẩn',
            'base_fee' => 35000, 'free_shipping_threshold' => 1500000, 'is_active' => true, 'sort_order' => 1,
        ]);
        PaymentMethod::factory()->create(['code' => 'cod', 'name' => 'Thanh toán khi nhận hàng (COD)', 'is_active' => true, 'sort_order' => 1]);
        PaymentMethod::factory()->create(['code' => 'bank_transfer', 'name' => 'Chuyển khoản ngân hàng', 'is_active' => true, 'sort_order' => 2]);

        $product = Product::factory()->create(['status' => 'active', 'published_at' => now()->subDay(), 'price' => 690000]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'status' => 'active', 'price' => 690000]);
        Inventory::factory()->create([
            'product_variant_id' => $variant->id, 'warehouse_id' => $warehouse->id,
            'quantity_on_hand' => 10, 'quantity_reserved' => 0,
        ]);
        $this->variantId = $variant->id;
    }

    private int $variantId;

    private function placeGuestOrder(string $paymentCode): array
    {
        $token = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $this->withHeaders(['X-Guest-Token' => $token])
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $this->variantId, 'quantity' => 1])
            ->assertOk();
        $this->flushHeaders();

        return $this->withHeaders([
            'X-Guest-Token' => $token,
            'Idempotency-Key' => Str::uuid()->toString(),
        ])->postJson('/api/v1/checkout', [
            'customer_name' => 'Nguyễn Thanh Hà',
            'customer_phone' => '0901234567',
            'customer_email' => 'ha@example.com',
            'payment_method_code' => $paymentCode,
            'shipping_method_code' => 'standard',
            'terms_accepted' => true,
            'shipping_address' => [
                'recipient_name' => 'Nguyễn Thanh Hà', 'phone' => '0901234567',
                'email' => 'ha@example.com', 'province' => 'Hà Nội',
                'district' => 'Hoàn Kiếm', 'ward' => 'Hàng Trống',
                'address_line' => '24 Tràng Tiền', 'country_code' => 'VN',
            ],
        ])->assertCreated()->json('data');
    }

    public function test_checkout_methods_expose_public_bank_info(): void
    {
        $this->getJson('/api/v1/checkout/methods')->assertOk()
            ->assertJsonPath('data.bank_transfer.bank_name', 'VPBank')
            ->assertJsonPath('data.bank_transfer.bank_bin', '970432')
            ->assertJsonPath('data.bank_transfer.account_number', '0888652645')
            ->assertJsonPath('data.payment_methods.1.code', 'bank_transfer');
        $instruction = $this->getJson('/api/v1/checkout/methods')->json('data.payment_methods.1.instruction');
        $this->assertStringContainsString('VietQR', $instruction);
        $this->assertStringNotContainsString('Chưa có tài khoản', $instruction);
    }

    public function test_bank_transfer_order_returns_dynamic_qr_with_amount_and_order_code(): void
    {
        $order = $this->placeGuestOrder('bank_transfer');

        // 690.000 + phí giao 35.000 (dưới ngưỡng freeship) = 725.000.
        $this->assertSame('725000.00', $order['grand_total']);
        $bt = $order['bank_transfer'];
        $this->assertNotNull($bt);
        $this->assertSame('VPBank', $bt['bank_name']);
        $this->assertSame('0888652645', $bt['account_number']);
        $this->assertSame('725000', $bt['amount']);
        $this->assertSame('VELNORA '.$order['order_number'], $bt['transfer_content']);
        $this->assertStringContainsString('0006970432', $bt['qr_payload']);
        $this->assertStringContainsString('5406725000', $bt['qr_payload']);
        $this->assertStringContainsString($order['order_number'], $bt['qr_payload']);
        $this->assertStringStartsWith('<svg', $bt['qr_svg']);
        $this->assertSame('unpaid', $order['payment_status']);
    }

    public function test_cod_order_has_no_bank_qr(): void
    {
        $order = $this->placeGuestOrder('cod');
        $this->assertNull($order['bank_transfer']);
    }

    public function test_guest_lookup_shows_qr_only_with_correct_contact(): void
    {
        $order = $this->placeGuestOrder('bank_transfer');
        $this->flushHeaders();

        $this->postJson('/api/v1/orders/lookup', [
            'order_number' => $order['order_number'], 'contact' => '0901234567',
        ])->assertOk()
            ->assertJsonPath('data.bank_transfer.account_number', '0888652645')
            ->assertJsonPath('data.bank_transfer.transfer_content', 'VELNORA '.$order['order_number']);

        // Sai liên hệ: 404 chung, không lộ thông tin chuyển khoản.
        $this->postJson('/api/v1/orders/lookup', [
            'order_number' => $order['order_number'], 'contact' => '0999999999',
        ])->assertNotFound()->assertJsonMissingPath('data.bank_transfer');
    }

    public function test_customer_order_detail_shows_qr_and_other_customer_cannot_see(): void
    {
        $owner = User::factory()->customer()->create();
        $ownerToken = $owner->createToken('test')->plainTextToken;
        $this->withHeaders($this->auth($ownerToken))
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $this->variantId, 'quantity' => 1])
            ->assertOk();
        $this->flushHeaders();
        $placed = $this->withHeaders($this->auth($ownerToken) + ['Idempotency-Key' => Str::uuid()->toString()])
            ->postJson('/api/v1/checkout', [
                'customer_name' => 'Nguyễn Thanh Hà', 'customer_phone' => '0901234567',
                'customer_email' => 'ha@example.com', 'payment_method_code' => 'bank_transfer',
                'shipping_method_code' => 'standard', 'terms_accepted' => true,
                'shipping_address' => [
                    'recipient_name' => 'Nguyễn Thanh Hà', 'phone' => '0901234567',
                    'email' => 'ha@example.com', 'province' => 'Hà Nội', 'district' => 'Hoàn Kiếm',
                    'ward' => 'Hàng Trống', 'address_line' => '24 Tràng Tiền', 'country_code' => 'VN',
                ],
            ])->assertCreated()->json('data');

        $this->flushHeaders();
        $this->withHeaders($this->auth($ownerToken))
            ->getJson('/api/v1/customer/orders/'.$placed['id'])->assertOk()
            ->assertJsonPath('data.bank_transfer.account_number', '0888652645');

        $other = User::factory()->customer()->create();
        $this->flushHeaders();
        $this->withHeaders($this->auth($other->createToken('test')->plainTextToken))
            ->getJson('/api/v1/customer/orders/'.$placed['id'])->assertNotFound();
    }
}
