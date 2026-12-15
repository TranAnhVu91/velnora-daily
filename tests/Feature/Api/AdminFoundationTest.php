<?php

namespace Tests\Feature\Api;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Giai đoạn 1 – Admin Foundation: cổng đăng nhập quản trị, RBAC dashboard.view,
 * audit đăng nhập/đăng xuất, trang /admin. Customer/guest không vào được Admin
 * ở cả UI lẫn API; quyền luôn kiểm tra ở backend.
 */
class AdminFoundationTest extends ApiTestCase
{
    private function staffWithDashboard(array $attrs = []): User
    {
        $user = User::factory()->create(array_merge([
            'email' => 'staff-'.uniqid().'@example.com',
            'password' => Hash::make('AdminPass123'),
            'status' => 'active',
        ], $attrs));
        $permission = Permission::firstOrCreate(
            ['name' => 'dashboard.view', 'guard_name' => 'web'],
            ['description' => 'dashboard.view']
        );
        $user->permissions()->syncWithoutDetaching([$permission->id]);

        return $user;
    }

    public function test_admin_page_is_served_without_storefront_data(): void
    {
        $this->get('/admin')->assertOk()
            ->assertSee('Đăng nhập Admin')
            ->assertSee('velnora_admin_token', false);
        $this->get('/admin/login')->assertOk();
        // Storefront không bị ảnh hưởng.
        $this->get('/')->assertOk();
    }

    public function test_guest_cannot_access_admin_session_api(): void
    {
        $this->getJson('/api/v1/admin/me')->assertStatus(401);
        $this->postJson('/api/v1/admin/auth/logout')->assertStatus(401);
    }

    public function test_customer_with_correct_password_is_denied_and_gets_no_token(): void
    {
        $customer = User::factory()->customer()->create([
            'email' => 'khach@example.com',
            'password' => Hash::make('CustomerPass123'),
            'status' => 'active',
        ]);

        $this->postJson('/api/v1/admin/auth/login', [
            'login' => 'khach@example.com',
            'password' => 'CustomerPass123',
        ])->assertStatus(403)->assertJsonMissingPath('data.token');

        $this->assertSame(0, $customer->tokens()->count());
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $customer->id,
            'action' => 'admin.login_denied',
        ]);

        // Token storefront của customer cũng không qua được cổng admin/me.
        $token = $customer->createToken('storefront')->plainTextToken;
        $this->getJson('/api/v1/admin/me', $this->auth($token))->assertStatus(403);
    }

    public function test_staff_without_dashboard_permission_is_denied(): void
    {
        [, $token] = $this->userWithPermissions(['products.view'], [
            'email' => 'thieu-quyen@example.com',
            'password' => Hash::make('StaffPass123'),
            'status' => 'active',
        ]);

        $this->postJson('/api/v1/admin/auth/login', [
            'login' => 'thieu-quyen@example.com',
            'password' => 'StaffPass123',
        ])->assertStatus(403);

        $this->getJson('/api/v1/admin/me', $this->auth($token))->assertStatus(403);
        // API module của chính họ vẫn theo quyền riêng (không bị cổng dashboard chặn oan).
        $this->getJson('/api/v1/admin/products', $this->auth($token))->assertOk();
    }

    public function test_staff_login_me_and_logout_with_audit_and_token_revocation(): void
    {
        $staff = $this->staffWithDashboard();

        $login = $this->postJson('/api/v1/admin/auth/login', [
            'login' => $staff->email,
            'password' => 'AdminPass123',
        ])->assertOk()
            ->assertJsonPath('data.user.email', $staff->email)
            ->assertJsonPath('data.token_type', 'Bearer');
        $token = $login->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertContains('dashboard.view', $login->json('data.user.permissions'));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $staff->id, 'action' => 'admin.login']);

        $this->getJson('/api/v1/admin/me', $this->auth($token))->assertOk()
            ->assertJsonPath('data.id', $staff->id);

        $this->postJson('/api/v1/admin/auth/logout', [], $this->auth($token))->assertOk();
        $this->assertDatabaseHas('activity_logs', ['user_id' => $staff->id, 'action' => 'admin.logout']);

        // Token đã thu hồi: dùng lại bị 401.
        $this->getJson('/api/v1/admin/me', $this->auth($token))->assertStatus(401);
    }

    public function test_wrong_password_and_inactive_staff_are_rejected(): void
    {
        $staff = $this->staffWithDashboard();

        $this->postJson('/api/v1/admin/auth/login', [
            'login' => $staff->email,
            'password' => 'SaiMatKhau123',
        ])->assertStatus(401);
        $this->postJson('/api/v1/admin/auth/login', [
            'login' => 'khong-ton-tai@example.com',
            'password' => 'AdminPass123',
        ])->assertStatus(401);

        $inactive = $this->staffWithDashboard(['status' => 'inactive']);
        $this->postJson('/api/v1/admin/auth/login', [
            'login' => $inactive->email,
            'password' => 'AdminPass123',
        ])->assertStatus(403);
    }

    public function test_expired_admin_token_is_rejected(): void
    {
        $staff = $this->staffWithDashboard();
        $token = $staff->createToken('admin', ['*'], now()->subMinute())->plainTextToken;

        $this->getJson('/api/v1/admin/me', $this->auth($token))->assertStatus(401);
    }

    public function test_seeded_staff_roles_have_dashboard_view_customer_does_not(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        foreach (['Super Admin', 'Admin', 'Product Manager', 'Order Manager', 'Inventory Manager', 'Customer Support'] as $roleName) {
            $role = Role::where('name', $roleName)->firstOrFail();
            $this->assertTrue(
                $role->permissions->contains('name', 'dashboard.view'),
                "{$roleName} phải có dashboard.view"
            );
        }
        $customer = Role::where('name', 'Customer')->firstOrFail();
        $this->assertFalse($customer->permissions->contains('name', 'dashboard.view'));
        $this->assertSame(34, Permission::count());
    }
}
