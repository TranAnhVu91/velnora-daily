<?php

namespace Tests\Feature\Api;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthApiTest extends ApiTestCase
{
    private function makeUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin-test@example.com',
            'password' => Hash::make('mat-khau-test-123'),
            'status' => 'active',
        ], $attrs));
    }

    public function test_login_me_logout_flow(): void
    {
        $this->makeUser();
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin-test@example.com', 'password' => 'mat-khau-test-123', 'device_name' => 'test',
        ])->assertOk()->assertJsonPath('success', true)->assertJsonPath('data.token_type', 'Bearer');
        $token = $login->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertArrayNotHasKey('password', $login->json('data.user'));

        $this->withHeaders($this->auth($token))->getJson('/api/v1/auth/me')
            ->assertOk()->assertJsonPath('data.email', 'admin-test@example.com');
        $this->withHeaders($this->auth($token))->postJson('/api/v1/auth/logout')->assertOk();
        // Token đã thu hồi không dùng lại được.
        $this->withHeaders($this->auth($token))->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_login_wrong_password_and_inactive_account(): void
    {
        $this->makeUser();
        $this->postJson('/api/v1/auth/login', ['email' => 'admin-test@example.com', 'password' => 'sai'])
            ->assertUnauthorized()->assertJsonPath('success', false);
        $this->postJson('/api/v1/auth/login', ['email' => 'khong-co@example.com', 'password' => 'sai'])
            ->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => 'khong-phai-email', 'password' => 'x'])
            ->assertUnprocessable()->assertJsonStructure(['success', 'message', 'errors' => ['email']]);

        $this->makeUser(['email' => 'khoa@example.com', 'status' => 'inactive']);
        $this->postJson('/api/v1/auth/login', ['email' => 'khoa@example.com', 'password' => 'mat-khau-test-123'])
            ->assertForbidden();
    }

    public function test_inactive_user_token_is_blocked_and_revoke_all_and_idor(): void
    {
        [$user, $token] = $this->userWithPermissions(['products.view']);
        $other = User::factory()->create();
        $otherTokenId = $other->createToken('other')->accessToken->id;

        // Không thu hồi được token của người khác (404, chống IDOR).
        $this->withHeaders($this->auth($token))->deleteJson('/api/v1/auth/tokens/'.$otherTokenId)->assertNotFound();
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $otherTokenId]);

        $user->update(['status' => 'inactive']);
        $this->withHeaders($this->auth($token))->getJson('/api/v1/auth/me')->assertForbidden();
        $user->update(['status' => 'active']);
        $this->withHeaders($this->auth($token))->postJson('/api/v1/auth/revoke-all')
            ->assertOk()->assertJsonPath('data.revoked_tokens', 1);
        $this->withHeaders($this->auth($token))->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_login_rate_limit(): void
    {
        $this->makeUser();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'admin-test@example.com', 'password' => 'sai'])
                ->assertUnauthorized();
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'admin-test@example.com', 'password' => 'sai'])
            ->assertTooManyRequests()->assertJsonPath('success', false);
    }

    public function test_guest_and_customer_cannot_access_admin(): void
    {
        $this->getJson('/api/v1/admin/products')->assertUnauthorized();
        $this->postJson('/api/v1/admin/products', ['name' => 'X', 'price' => 1000])->assertUnauthorized();

        $customer = $this->customerToken();
        $this->withHeaders($this->auth($customer))->getJson('/api/v1/admin/products')->assertForbidden();
        $this->withHeaders($this->auth($customer))->postJson('/api/v1/admin/products', ['name' => 'X', 'price' => 1000])
            ->assertForbidden();
        $this->withHeaders($this->auth($customer))->getJson('/api/v1/admin/categories')->assertForbidden();
    }

    public function test_admin_role_without_permission_is_not_all_powerful(): void
    {
        // Role tên "Admin" nhưng không gán permission nào => vẫn bị chặn.
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $user->roles()->attach($role->id);
        $token = $user->createToken('test')->plainTextToken;
        $this->withHeaders($this->auth($token))->getJson('/api/v1/admin/products')->assertForbidden();
        $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/products', ['name' => 'X', 'price' => 1])
            ->assertForbidden();

        // Chỉ có products.view: xem được, không tạo/sửa/xóa được.
        [, $viewer] = $this->userWithPermissions(['products.view']);
        $this->withHeaders($this->auth($viewer))->getJson('/api/v1/admin/products')->assertOk();
        $this->withHeaders($this->auth($viewer))->postJson('/api/v1/admin/products', ['name' => 'X', 'price' => 1])
            ->assertForbidden();
    }
}
