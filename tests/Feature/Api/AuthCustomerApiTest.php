<?php

namespace Tests\Feature\Api;

use App\Models\CustomerAddress;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\Shipment;
use App\Models\ShipmentHistory;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

class AuthCustomerApiTest extends ApiTestCase
{
    private function registerPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Nguyễn Thanh Hà',
            'email' => 'ha.nguyen@example.com',
            'phone' => '0901234567',
            'password' => 'matkhau123',
            'password_confirmation' => 'matkhau123',
            'terms' => true,
        ], $overrides);
    }

    private function makeCustomer(array $attrs = []): User
    {
        return User::factory()->customer()->create(array_merge([
            'email' => 'khach-test@example.com',
            'phone' => '0912345678',
            'password' => Hash::make('matkhau123'),
            'status' => 'active',
        ], $attrs));
    }

    public function test_register_creates_customer_profile_role_and_token(): void
    {
        Role::firstOrCreate(['name' => 'Customer', 'guard_name' => 'web']);

        $response = $this->postJson('/api/v1/auth/register', $this->registerPayload())
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'ha.nguyen@example.com')
            ->assertJsonPath('data.user.phone', '0901234567')
            // Chưa xác minh email nhưng vẫn cấp token/mua hàng được.
            ->assertJsonPath('data.user.email_verified_at', null)
            ->assertJsonPath('data.user.profile.last_name', 'Nguyễn')
            ->assertJsonPath('data.user.profile.first_name', 'Thanh Hà')
            ->assertJsonPath('data.user.roles.0', 'Customer');
        $this->assertNotEmpty($response->json('data.token'));
        $this->assertArrayNotHasKey('password', $response->json('data.user'));

        $user = User::where('email', 'ha.nguyen@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('matkhau123', $user->password));
        $this->assertDatabaseHas('customer_profiles', ['user_id' => $user->id]);
        // Token mặc định hết hạn ~7 ngày.
        $expires = $user->tokens()->first()->expires_at;
        $this->assertTrue($expires->between(now()->addDays(6), now()->addDays(8)));

        $this->withHeaders($this->auth($response->json('data.token')))
            ->getJson('/api/v1/auth/me')->assertOk()
            ->assertJsonPath('data.profile.first_name', 'Thanh Hà');
    }

    public function test_register_rejects_duplicate_email_phone_terms_and_weak_password(): void
    {
        $existing = $this->makeCustomer();

        $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'email' => $existing->email, 'phone' => '0987654321',
        ]))->assertUnprocessable()->assertJsonStructure(['errors' => ['email']]);

        $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'email' => 'khac@example.com', 'phone' => $existing->phone,
        ]))->assertUnprocessable()->assertJsonStructure(['errors' => ['phone']]);

        $this->postJson('/api/v1/auth/register', $this->registerPayload(['terms' => false]))
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['terms']]);

        $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'password' => 'ngan', 'password_confirmation' => 'ngan',
        ]))->assertUnprocessable()->assertJsonStructure(['errors' => ['password']]);

        // Soft-deleted vẫn giữ email/phone (unique DB): không đăng ký lại, không 500.
        $existing->delete();
        $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'email' => $existing->email, 'phone' => '0987654321',
        ]))->assertUnprocessable()->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_login_by_email_phone_remember_expiry_and_errors(): void
    {
        $user = $this->makeCustomer();

        // Email cũ (tương thích ngược).
        $byEmail = $this->postJson('/api/v1/auth/login', [
            'email' => 'khach-test@example.com', 'password' => 'matkhau123',
        ])->assertOk()->assertJsonPath('data.user.id', $user->id);
        $expires = $user->tokens()->latest('id')->first()->expires_at;
        $this->assertTrue($expires->between(now()->addDays(6), now()->addDays(8)));
        $this->assertNotEmpty($byEmail->json('data.expires_at'));

        // Phone qua field login + remember => ~30 ngày.
        $this->postJson('/api/v1/auth/login', [
            'login' => '0912 345 678', 'password' => 'matkhau123', 'remember' => true,
        ])->assertOk();
        $expires = $user->tokens()->latest('id')->first()->expires_at;
        $this->assertTrue($expires->between(now()->addDays(29), now()->addDays(31)));

        // Phone qua field email cũ cũng được.
        $this->postJson('/api/v1/auth/login', [
            'email' => '0912345678', 'password' => 'matkhau123',
        ])->assertOk();

        // Sai mật khẩu / không tồn tại: cùng 401 thông điệp chung.
        $wrong = $this->postJson('/api/v1/auth/login', [
            'login' => '0912345678', 'password' => 'sai-mat-khau',
        ])->assertUnauthorized();
        $missing = $this->postJson('/api/v1/auth/login', [
            'login' => '0999999999', 'password' => 'sai-mat-khau',
        ])->assertUnauthorized();
        $this->assertSame($wrong->json('message'), $missing->json('message'));

        // Inactive: 403 dù mật khẩu đúng.
        $user->update(['status' => 'inactive']);
        $this->postJson('/api/v1/auth/login', [
            'login' => 'khach-test@example.com', 'password' => 'matkhau123',
        ])->assertForbidden();
    }

    public function test_register_and_login_merge_guest_cart(): void
    {
        $warehouse = Warehouse::factory()->create();
        ShippingMethod::factory()->create(['code' => 'standard', 'is_active' => true]);
        $product = Product::factory()->create(['status' => 'active', 'published_at' => now()->subDay(), 'price' => 500000]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'status' => 'active', 'price' => 500000]);
        Inventory::factory()->create([
            'product_variant_id' => $variant->id, 'warehouse_id' => $warehouse->id,
            'quantity_on_hand' => 10, 'quantity_reserved' => 0,
        ]);

        $guestToken = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $this->withHeaders(['X-Guest-Token' => $guestToken])
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 2])->assertOk();

        $this->flushHeaders();
        $registered = $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'guest_token' => $guestToken,
        ]))->assertCreated()
            ->assertJsonPath('data.cart.total_quantity', 2)
            ->assertJsonPath('data.cart.merge.merged_lines', 1);
        $this->assertDatabaseHas('carts', ['status' => 'merged']);

        // Login merge tiếp một giỏ guest khác.
        $this->flushHeaders();
        $guestToken2 = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $this->withHeaders(['X-Guest-Token' => $guestToken2])
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 1])->assertOk();
        $this->flushHeaders();
        $this->postJson('/api/v1/auth/login', [
            'login' => 'ha.nguyen@example.com', 'password' => 'matkhau123', 'guest_token' => $guestToken2,
        ])->assertOk()->assertJsonPath('data.cart.total_quantity', 3);
        $this->assertNotEmpty($registered->json('data.token'));
    }

    public function test_change_password_revokes_other_tokens_keeps_current(): void
    {
        $user = $this->makeCustomer();
        $current = $user->createToken('current')->plainTextToken;
        $other = $user->createToken('other')->plainTextToken;

        // Sai mật khẩu hiện tại.
        $this->withHeaders($this->auth($current))->postJson('/api/v1/auth/change-password', [
            'current_password' => 'sai', 'new_password' => 'matkhaumoi456', 'new_password_confirmation' => 'matkhaumoi456',
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['current_password']]);

        $this->withHeaders($this->auth($current))->postJson('/api/v1/auth/change-password', [
            'current_password' => 'matkhau123', 'new_password' => 'matkhaumoi456', 'new_password_confirmation' => 'matkhaumoi456',
        ])->assertOk();

        // Token hiện tại còn dùng được, token khác bị thu hồi.
        $this->withHeaders($this->auth($current))->getJson('/api/v1/auth/me')->assertOk();
        $this->withHeaders($this->auth($other))->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->assertTrue(Hash::check('matkhaumoi456', $user->fresh()->password));
    }

    public function test_forgot_password_does_not_enumerate_and_sends_reset_notification(): void
    {
        Notification::fake();
        $user = $this->makeCustomer();

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])
            ->assertOk()->assertJsonPath('success', true);
        $this->assertArrayNotHasKey('token', $known->json('data') ?? []);
        $this->assertStringNotContainsString('token=', $known->getContent());

        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
            $mail = $notification->toMail($user);
            $this->assertStringContainsString('/#/reset-password?token=', $mail->actionUrl);
            $this->assertStringContainsString('email='.urlencode($user->email), $mail->actionUrl);

            return true;
        });

        // Email không tồn tại: cùng status + cùng thông điệp, không gửi mail.
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'khong-co@example.com'])
            ->assertOk();
        $this->assertSame($known->json('message'), $unknown->json('message'));
        Notification::assertSentTimes(ResetPasswordNotification::class, 1);
    }

    public function test_reset_password_valid_expired_reused_and_revokes_tokens(): void
    {
        $user = $this->makeCustomer();
        $oldToken = $user->createToken('old')->plainTextToken;

        $token = Password::createToken($user);
        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'matkhaumoi789', 'password_confirmation' => 'matkhaumoi789',
        ])->assertOk();
        $this->assertTrue(Hash::check('matkhaumoi789', $user->fresh()->password));
        // Mọi token cũ bị thu hồi.
        $this->withHeaders($this->auth($oldToken))->getJson('/api/v1/auth/me')->assertUnauthorized();

        // Dùng lại token cũ: bị từ chối.
        $this->flushHeaders();
        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'matkhaukhac111', 'password_confirmation' => 'matkhaukhac111',
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['token']]);

        // Token hết hạn (quá 60 phút): bị từ chối.
        $expired = Password::createToken($user);
        DB::table('password_reset_tokens')->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);
        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $expired, 'email' => $user->email,
            'password' => 'matkhaukhac111', 'password_confirmation' => 'matkhaukhac111',
        ])->assertUnprocessable();

        // Đăng nhập bằng mật khẩu mới được.
        $this->postJson('/api/v1/auth/login', [
            'login' => $user->email, 'password' => 'matkhaumoi789',
        ])->assertOk();
    }

    public function test_profile_overview_and_update_with_phone_unique(): void
    {
        $user = $this->makeCustomer();
        $user->profile()->create(['first_name' => 'Test', 'last_name' => 'Khách', 'gender' => 'female']);
        $other = User::factory()->create(['phone' => '0933333333']);
        $token = $user->createToken('test')->plainTextToken;
        $h = $this->auth($token);

        Order::factory()->create(['user_id' => $user->id, 'order_status' => 'delivered', 'payment_status' => 'paid', 'grand_total' => 1000000]);
        Order::factory()->create(['user_id' => $user->id, 'order_status' => 'pending', 'grand_total' => 500000]);
        Order::factory()->create(['user_id' => $other->id, 'order_status' => 'delivered', 'grand_total' => 9000000]);
        CustomerAddress::factory()->default()->create(['user_id' => $user->id]);

        $this->withHeaders($h)->getJson('/api/v1/customer/overview')->assertOk()
            ->assertJsonPath('data.stats.orders_count', 2)
            ->assertJsonPath('data.stats.delivered_count', 1)
            ->assertJsonPath('data.stats.total_spent', '1000000.00')
            ->assertJsonPath('data.default_address.is_default', true)
            ->assertJsonCount(2, 'data.recent_orders');

        $this->withHeaders($h)->putJson('/api/v1/customer/profile', [
            'name' => 'Khách Test Mới', 'phone' => '0909 888 777',
            'first_name' => 'Test Mới', 'last_name' => 'Khách',
            'date_of_birth' => '1995-05-20', 'gender' => 'female',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Khách Test Mới')
            ->assertJsonPath('data.phone', '0909888777')
            ->assertJsonPath('data.profile.date_of_birth', '1995-05-20');

        // Phone trùng người khác: 422; giữ nguyên phone của mình: OK.
        $this->withHeaders($h)->putJson('/api/v1/customer/profile', ['phone' => '0933333333'])
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['phone']]);
        $this->withHeaders($h)->putJson('/api/v1/customer/profile', ['phone' => '0909888777'])->assertOk();

        // Guest không vào được customer API.
        $this->flushHeaders();
        $this->getJson('/api/v1/customer/overview')->assertUnauthorized();
        $this->getJson('/api/v1/customer/profile')->assertUnauthorized();
    }

    public function test_addresses_crud_default_uniqueness_and_idor(): void
    {
        $user = $this->makeCustomer();
        $token = $user->createToken('test')->plainTextToken;
        $h = $this->auth($token);
        $payload = [
            'label' => 'Nhà riêng', 'recipient_name' => 'Khách Test', 'phone' => '0912345678',
            'province' => 'Hà Nội', 'district' => 'Quận Cầu Giấy', 'ward' => 'Phường Dịch Vọng',
            'address_line' => 'Số 12, đường Xuân Thủy',
        ];

        // Địa chỉ đầu tiên tự mặc định.
        $first = $this->withHeaders($h)->postJson('/api/v1/customer/addresses', $payload)
            ->assertCreated()->assertJsonPath('data.is_default', true);
        $firstId = $first->json('data.id');

        // Địa chỉ thứ hai không mặc định; đặt mặc định thì duy nhất.
        $second = $this->withHeaders($h)->postJson('/api/v1/customer/addresses', array_merge($payload, ['label' => 'Công ty']))
            ->assertCreated()->assertJsonPath('data.is_default', false);
        $secondId = $second->json('data.id');
        $this->withHeaders($h)->postJson("/api/v1/customer/addresses/{$secondId}/default")
            ->assertOk()->assertJsonPath('data.is_default', true);
        $this->assertSame(1, $user->addresses()->where('is_default', true)->count());
        $this->assertFalse((bool) CustomerAddress::find($firstId)->is_default);

        // Sửa địa chỉ.
        $this->withHeaders($h)->putJson("/api/v1/customer/addresses/{$firstId}", ['province' => 'Đà Nẵng'])
            ->assertOk()->assertJsonPath('data.province', 'Đà Nẵng');

        // IDOR: khách khác không xem/sửa/xoá/đặt mặc định được (404).
        $otherToken = User::factory()->customer()->create()->createToken('other')->plainTextToken;
        $oh = $this->auth($otherToken);
        $this->withHeaders($oh)->getJson("/api/v1/customer/addresses/{$firstId}")->assertNotFound();
        $this->withHeaders($oh)->putJson("/api/v1/customer/addresses/{$firstId}", ['province' => 'X'])->assertNotFound();
        $this->withHeaders($oh)->deleteJson("/api/v1/customer/addresses/{$firstId}")->assertNotFound();
        $this->withHeaders($oh)->postJson("/api/v1/customer/addresses/{$firstId}/default")->assertNotFound();
        $this->withHeaders($oh)->getJson('/api/v1/customer/addresses')->assertOk()->assertJsonCount(0, 'data');

        // Xoá địa chỉ mặc định: địa chỉ còn lại mới nhất thành mặc định.
        $this->withHeaders($h)->deleteJson("/api/v1/customer/addresses/{$secondId}")->assertOk();
        $this->assertTrue((bool) CustomerAddress::find($firstId)->is_default);
        $this->assertSoftDeleted('customer_addresses', ['id' => $secondId]);

        // Xoá nốt: không còn mặc định, danh sách trống.
        $this->withHeaders($h)->deleteJson("/api/v1/customer/addresses/{$firstId}")->assertOk();
        $this->withHeaders($h)->getJson('/api/v1/customer/addresses')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_customer_orders_list_filter_search_sort_pagination_detail_idor(): void
    {
        $user = $this->makeCustomer();
        $token = $user->createToken('test')->plainTextToken;
        $h = $this->auth($token);

        $delivered = Order::factory()->create([
            'user_id' => $user->id, 'order_number' => 'ORD-TEST-0001',
            'order_status' => 'delivered', 'payment_status' => 'paid', 'grand_total' => 2000000,
        ]);
        Order::factory()->create([
            'user_id' => $user->id, 'order_number' => 'ORD-TEST-0002',
            'order_status' => 'pending', 'payment_status' => 'unpaid', 'grand_total' => 500000,
        ]);
        Order::factory()->create([
            'user_id' => $user->id, 'order_number' => 'ORD-TEST-0003',
            'order_status' => 'pending', 'payment_status' => 'paid', 'grand_total' => 3000000,
        ]);
        $foreign = Order::factory()->create(['order_number' => 'ORD-TEST-9999']);

        OrderItem::factory()->create([
            'order_id' => $delivered->id, 'product_variant_id' => null, 'product_id' => null,
            'product_name_snapshot' => 'Váy lụa mẫu', 'sku_snapshot' => 'VDN-TEST-M',
            'color_name_snapshot' => 'Kem', 'size_name_snapshot' => 'M',
            'unit_price' => 2000000, 'quantity' => 1, 'line_total' => 2000000,
        ]);
        OrderAddress::factory()->create(['order_id' => $delivered->id]);
        Payment::factory()->paid()->create([
            'order_id' => $delivered->id, 'amount' => 2000000,
            'raw_response' => ['secret_gateway_payload' => 'khong-duoc-lo'],
        ]);
        $shipment = Shipment::factory()->delivered()->create(['order_id' => $delivered->id]);
        ShipmentHistory::factory()->delivered()->create(['shipment_id' => $shipment->id]);
        OrderStatusHistory::factory()->create(['order_id' => $delivered->id, 'to_status' => 'delivered', 'from_status' => 'shipping']);

        // Danh sách + phân trang.
        $this->withHeaders($h)->getJson('/api/v1/customer/orders?per_page=2&page=1')->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3)->assertJsonPath('meta.last_page', 2);
        // Lọc trạng thái + thanh toán.
        $this->withHeaders($h)->getJson('/api/v1/customer/orders?order_status=pending&payment_status=paid')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.order_number', 'ORD-TEST-0003');
        // Tìm theo mã đơn.
        $this->withHeaders($h)->getJson('/api/v1/customer/orders?keyword=0001')
            ->assertOk()->assertJsonCount(1, 'data');
        // Sort tổng tiền giảm dần.
        $this->withHeaders($h)->getJson('/api/v1/customer/orders?sort=total_desc')
            ->assertOk()->assertJsonPath('data.0.order_number', 'ORD-TEST-0003');
        $this->withHeaders($h)->getJson('/api/v1/customer/orders?sort=oldest')
            ->assertOk()->assertJsonPath('data.0.order_number', 'ORD-TEST-0001');
        // Sort/filter ngoài whitelist: 422.
        $this->withHeaders($h)->getJson('/api/v1/customer/orders?sort=random')->assertUnprocessable();
        $this->withHeaders($h)->getJson('/api/v1/customer/orders?order_status=unknown')->assertUnprocessable();

        // Chi tiết theo id và theo order_number; không lộ raw payload.
        $detail = $this->withHeaders($h)->getJson("/api/v1/customer/orders/{$delivered->id}")->assertOk()
            ->assertJsonPath('data.items.0.product_name', 'Váy lụa mẫu')
            ->assertJsonPath('data.shipping_address.type', 'shipping')
            ->assertJsonPath('data.payments.0.status', 'paid')
            ->assertJsonPath('data.shipments.0.shipping_status', 'delivered')
            ->assertJsonPath('data.status_histories.0.to_status', 'delivered');
        $this->assertStringNotContainsString('khong-duoc-lo', $detail->getContent());
        $this->assertArrayNotHasKey('raw_response', $detail->json('data.payments.0'));
        $this->withHeaders($h)->getJson('/api/v1/customer/orders/ORD-TEST-0001')->assertOk();

        // IDOR: đơn của khách khác 404 cả id lẫn mã.
        $this->withHeaders($h)->getJson("/api/v1/customer/orders/{$foreign->id}")->assertNotFound();
        $this->withHeaders($h)->getJson('/api/v1/customer/orders/ORD-TEST-9999')->assertNotFound();
    }

    public function test_auth_rate_limits_register_forgot_reset(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/register', $this->registerPayload([
                'email' => "rate{$i}@example.com", 'phone' => '090000000'.$i, 'terms' => false,
            ]))->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/register', $this->registerPayload())->assertTooManyRequests();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'rate@example.com'])->assertOk();
        }
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'rate@example.com'])->assertTooManyRequests();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/reset-password', [
                'token' => 'sai', 'email' => 'rate@example.com',
                'password' => 'matkhau123', 'password_confirmation' => 'matkhau123',
            ])->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'sai', 'email' => 'rate@example.com',
            'password' => 'matkhau123', 'password_confirmation' => 'matkhau123',
        ])->assertTooManyRequests();
    }
}
