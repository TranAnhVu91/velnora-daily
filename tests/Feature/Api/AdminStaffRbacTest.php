<?php

namespace Tests\Feature\Api;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/**
 * Giai đoạn 8 – Staff & RBAC: CRUD nhân viên/vai trò, ma trận quyền,
 * không tự nâng quyền, Admin không cấp Super Admin, bảo vệ Super Admin
 * active cuối cùng, khóa/đổi vai trò thu hồi token, RBAC thiếu quyền.
 */
class AdminStaffRbacTest extends ApiTestCase
{
    private function role(string $name, array $permissions = []): Role
    {
        $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['description' => $name]);
        foreach ($permissions as $perm) {
            $permission = Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web'], ['description' => $perm]);
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }

        return $role;
    }

    private function staffWithRole(Role $role, array $attrs = []): array
    {
        $user = User::factory()->create($attrs);
        $user->roles()->syncWithoutDetaching([$role->id]);

        return [$user, $user->createToken('test')->plainTextToken];
    }

    private function superAdmin(array $attrs = []): array
    {
        return $this->staffWithRole($this->role('Super Admin'), $attrs);
    }

    public function test_staff_crud_lock_revoke_and_customer_hidden(): void
    {
        Notification::fake();
        [$sa, $token] = $this->superAdmin();
        $pm = $this->role('Product Manager', ['dashboard.view', 'products.view']);
        $customer = User::factory()->customer()->create();

        // Tạo nhân viên mật khẩu tạm.
        $created = $this->postJson('/api/v1/admin/staff', [
            'name' => 'Nguyễn Văn An', 'email' => 'an@velnora.test', 'phone' => '0901112223',
            'password' => 'Temp1234', 'password_confirmation' => 'Temp1234',
            'role_ids' => [$pm->id],
        ], $this->auth($token))->assertCreated()
            ->assertJsonPath('data.roles.0.name', 'Product Manager')
            ->assertJsonPath('data.permissions.0', 'dashboard.view');
        $staffId = $created->json('data.id');
        $this->assertTrue(Hash::check('Temp1234', User::find($staffId)->password));
        $this->assertArrayNotHasKey('password', $created->json('data'));

        // Tạo nhân viên gửi reset, không mật khẩu tạm.
        $this->postJson('/api/v1/admin/staff', [
            'name' => 'Trần Thị Bích', 'email' => 'bich@velnora.test',
            'send_reset' => true, 'role_ids' => [$pm->id],
        ], $this->auth($token))->assertCreated();

        // Không mật khẩu, không send_reset => 422. Trùng email => 422. Role Customer => 422.
        $this->postJson('/api/v1/admin/staff', [
            'name' => 'Lê Cường', 'email' => 'cuong@velnora.test', 'role_ids' => [$pm->id],
        ], $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/v1/admin/staff', [
            'name' => 'Trùng', 'email' => 'an@velnora.test',
            'password' => 'Temp1234', 'password_confirmation' => 'Temp1234', 'role_ids' => [$pm->id],
        ], $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('email');
        $customerRole = Role::where('name', 'Customer')->first();
        $this->postJson('/api/v1/admin/staff', [
            'name' => 'Khách', 'email' => 'khach@velnora.test',
            'password' => 'Temp1234', 'password_confirmation' => 'Temp1234',
            'role_ids' => [$customerRole->id],
        ], $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('role_ids');

        // Danh sách chỉ nhân viên, không có khách hàng; tìm kiếm + lọc vai trò.
        $this->getJson('/api/v1/admin/staff', $this->auth($token))->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.status_counts.active', 3);
        $this->getJson('/api/v1/admin/staff?keyword=van%20an', $this->auth($token))->assertOk()
            ->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/admin/staff/{$customer->id}", $this->auth($token))->assertNotFound();

        // Khóa thu hồi token + chặn đăng nhập Admin; mở khóa lại.
        $staffUser = User::find($staffId);
        $staffToken = $staffUser->createToken('test')->plainTextToken;
        $this->postJson("/api/v1/admin/staff/{$staffId}/lock", [], $this->auth($token))->assertOk()
            ->assertJsonPath('data.status', 'inactive');
        $this->assertSame(0, $staffUser->tokens()->count());
        $this->getJson('/api/v1/admin/me', $this->auth($staffToken))->assertUnauthorized();
        $this->postJson("/api/v1/admin/staff/{$staffId}/unlock", [], $this->auth($token))->assertOk()
            ->assertJsonPath('data.status', 'active');

        // Xóa mềm + khôi phục.
        $this->deleteJson("/api/v1/admin/staff/{$staffId}", [], $this->auth($token))->assertOk();
        $this->getJson('/api/v1/admin/staff?trashed=only', $this->auth($token))->assertOk()
            ->assertJsonPath('meta.total', 1);
        $this->postJson("/api/v1/admin/staff/{$staffId}/restore", [], $this->auth($token))->assertOk();

        // Audit đủ, không chứa mật khẩu.
        $actions = ActivityLog::where('subject_id', $staffId)->pluck('action')->all();
        $this->assertContains('staff.created', $actions);
        $this->assertContains('staff.locked', $actions);
        $this->assertStringNotContainsString('Temp1234', ActivityLog::all()->toJson());
    }

    public function test_self_escalation_and_admin_cannot_grant_super_admin(): void
    {
        $saRole = $this->role('Super Admin');
        $adminRole = $this->role('Admin', ['dashboard.view', 'users.manage', 'products.view']);
        $pmRole = $this->role('Product Manager', ['dashboard.view', 'products.view']);
        [$admin, $adminToken] = $this->staffWithRole($adminRole);
        [$pm, $pmToken] = $this->staffWithRole($pmRole);
        // PM được cấp trực tiếp users.manage để thử tự nâng quyền.
        $usersManage = Permission::firstOrCreate(['name' => 'users.manage', 'guard_name' => 'web']);
        $pm->permissions()->syncWithoutDetaching([$usersManage->id]);

        // Admin thường tạo Super Admin => 403.
        $this->postJson('/api/v1/admin/staff', [
            'name' => 'Kẻ Xấu', 'email' => 'xau@velnora.test',
            'password' => 'Temp1234', 'password_confirmation' => 'Temp1234',
            'role_ids' => [$saRole->id],
        ], $this->auth($adminToken))->assertForbidden();

        // Admin gán vai trò có quyền vượt quyền của mình (roles.manage) => 403.
        $powerful = $this->role('Powerful Custom', ['roles.manage']);
        $this->postJson('/api/v1/admin/staff', [
            'name' => 'Kẻ Xấu 2', 'email' => 'xau2@velnora.test',
            'password' => 'Temp1234', 'password_confirmation' => 'Temp1234',
            'role_ids' => [$powerful->id],
        ], $this->auth($adminToken))->assertForbidden();

        // Tự sửa vai trò của chính mình => 403 (cả Admin lẫn PM).
        $this->patchJson("/api/v1/admin/staff/{$admin->id}", [
            'role_ids' => [$saRole->id],
        ], $this->auth($adminToken))->assertForbidden();
        $this->patchJson("/api/v1/admin/staff/{$pm->id}", [
            'role_ids' => [$adminRole->id],
        ], $this->auth($pmToken))->assertForbidden();

        // Tự khóa / tự xóa chính mình => 403.
        $this->postJson("/api/v1/admin/staff/{$admin->id}/lock", [], $this->auth($adminToken))->assertForbidden();
        $this->deleteJson("/api/v1/admin/staff/{$admin->id}", [], $this->auth($adminToken))->assertForbidden();

        // Sửa thông tin của chính mình (không đổi vai trò) vẫn được.
        $this->patchJson("/api/v1/admin/staff/{$admin->id}", [
            'name' => 'Admin Mới', 'role_ids' => [$adminRole->id],
        ], $this->auth($adminToken))->assertOk()->assertJsonPath('data.name', 'Admin Mới');
    }

    public function test_last_super_admin_protection_and_role_change_revokes_tokens(): void
    {
        $saRole = $this->role('Super Admin');
        $adminRole = $this->role('Admin', ['dashboard.view', 'users.manage']);
        [$sa1, $sa1Token] = $this->superAdmin();
        [$admin, $adminToken] = $this->staffWithRole($adminRole);

        // Admin thường sửa/khóa/xóa Super Admin => 403.
        $this->patchJson("/api/v1/admin/staff/{$sa1->id}", ['name' => 'Hack'], $this->auth($adminToken))->assertForbidden();
        $this->postJson("/api/v1/admin/staff/{$sa1->id}/lock", [], $this->auth($adminToken))->assertForbidden();
        $this->deleteJson("/api/v1/admin/staff/{$sa1->id}", [], $this->auth($adminToken))->assertForbidden();

        // Super Admin thứ hai: hạ quyền SA1 khi còn SA2 active thì được,
        // nhưng không hạ được SA active cuối cùng.
        [$sa2, $sa2Token] = $this->superAdmin();
        $this->patchJson("/api/v1/admin/staff/{$sa1->id}", [
            'role_ids' => [$adminRole->id],
        ], $this->auth($sa2Token))->assertOk();
        $this->assertSame(0, $sa1->fresh()->tokens()->count(), 'Đổi vai trò phải thu hồi token');

        // SA2 giờ là SA active cuối cùng: SA1 (nay là Admin) không chạm được,
        // và chính SA2 cũng không tự hạ/khóa/xóa.
        $sa1NewToken = $sa1->fresh()->createToken('test')->plainTextToken;
        $this->patchJson("/api/v1/admin/staff/{$sa2->id}", [
            'role_ids' => [$adminRole->id],
        ], $this->auth($sa1NewToken))->assertForbidden();
        $this->postJson("/api/v1/admin/staff/{$sa2->id}/lock", [], $this->auth($sa2Token))->assertForbidden();

        // Cấp lại SA cho SA1 rồi khóa SA2 (còn SA1 active) thì được.
        $this->patchJson("/api/v1/admin/staff/{$sa1->id}", [
            'role_ids' => [$saRole->id],
        ], $this->auth($sa2Token))->assertOk();
        $this->postJson("/api/v1/admin/staff/{$sa2->id}/lock", [], $this->auth($sa1->fresh()->createToken('t')->plainTextToken))
            ->assertOk();
        // SA1 là SA active cuối cùng: không ai khóa/xóa/hạ được nữa.
        // (SA2 đã khóa; dùng token mới của SA1 tự khóa bị chặn 403 tự thao tác.)
        $sa1Token2 = $sa1->fresh()->createToken('t2')->plainTextToken;
        $this->deleteJson("/api/v1/admin/staff/{$sa1->id}", [], $this->auth($sa1Token2))->assertForbidden();
    }

    public function test_roles_matrix_and_system_role_protection(): void
    {
        $this->role('Customer');
        $pmRole = $this->role('Product Manager', ['dashboard.view', 'products.view']);
        [$sa, $token] = $this->superAdmin();
        [$pm, $pmToken] = $this->staffWithRole($pmRole);
        $ordersView = Permission::firstOrCreate(['name' => 'orders.view', 'guard_name' => 'web']);
        $productsView = Permission::where('name', 'products.view')->first();

        // Danh sách vai trò + ma trận quyền.
        $roles = $this->getJson('/api/v1/admin/roles', $this->auth($token))->assertOk();
        $this->assertNotEmpty($roles->json('data'));
        $this->getJson('/api/v1/admin/permissions', $this->auth($token))->assertOk()
            ->assertJsonFragment(['name' => 'orders.view', 'group' => 'orders']);

        // Tạo vai trò tùy chỉnh kèm quyền.
        $custom = $this->postJson('/api/v1/admin/roles', [
            'name' => 'Kiểm Kho', 'description' => 'Chỉ xem tồn kho',
            'permission_ids' => [$productsView->id],
        ], $this->auth($token))->assertCreated()
            ->assertJsonPath('data.is_system', false)
            ->assertJsonPath('data.permissions_count', 1);
        $customId = $custom->json('data.id');

        // Lưu ma trận: thêm orders.view cho Product Manager, token PM bị thu hồi.
        $pmPermIds = $pmRole->permissions()->pluck('permissions.id')->all();
        $this->putJson("/api/v1/admin/roles/{$pmRole->id}/permissions", [
            'permission_ids' => [...$pmPermIds, $ordersView->id],
        ], $this->auth($token))->assertOk();
        $this->assertTrue($pm->fresh()->hasPermissionTo('orders.view'));
        $this->assertSame(0, $pm->fresh()->tokens()->count(), 'Đổi quyền vai trò phải thu hồi token nhân viên');

        // Vai trò hệ thống: không xóa, không đổi tên; SA/Customer bất biến cả ma trận.
        $this->deleteJson("/api/v1/admin/roles/{$pmRole->id}", [], $this->auth($token))->assertUnprocessable();
        $this->patchJson("/api/v1/admin/roles/{$pmRole->id}", ['name' => 'Đổi Tên'], $this->auth($token))
            ->assertUnprocessable();
        $saRole = Role::where('name', 'Super Admin')->first();
        $customerRole = Role::where('name', 'Customer')->first();
        $this->putJson("/api/v1/admin/roles/{$saRole->id}/permissions", [
            'permission_ids' => [],
        ], $this->auth($token))->assertUnprocessable();
        $this->putJson("/api/v1/admin/roles/{$customerRole->id}/permissions", [
            'permission_ids' => [$ordersView->id],
        ], $this->auth($token))->assertUnprocessable();
        $this->deleteJson("/api/v1/admin/roles/{$customerRole->id}", [], $this->auth($token))->assertUnprocessable();

        // Xóa vai trò tùy chỉnh đang có người => 422; gỡ người rồi xóa được.
        [$checker] = $this->staffWithRole(Role::find($customId));
        $this->deleteJson("/api/v1/admin/roles/{$customId}", [], $this->auth($token))->assertUnprocessable();
        $checker->roles()->detach($customId);
        $this->deleteJson("/api/v1/admin/roles/{$customId}", [], $this->auth($token))->assertOk();

        // Permission ID không tồn tại => 422, không tin frontend.
        $this->putJson("/api/v1/admin/roles/{$pmRole->id}/permissions", [
            'permission_ids' => [999999],
        ], $this->auth($token))->assertUnprocessable();
    }

    public function test_rbac_missing_permissions_and_profile(): void
    {
        $pmRole = $this->role('Product Manager', ['dashboard.view', 'products.view']);
        [$pm, $pmToken] = $this->staffWithRole($pmRole);
        $customerToken = $this->customerToken();

        // Thiếu users.manage / roles.manage => 403; khách hàng => 403.
        $this->getJson('/api/v1/admin/staff', $this->auth($pmToken))->assertForbidden();
        $this->getJson('/api/v1/admin/roles', $this->auth($pmToken))->assertForbidden();
        $this->postJson('/api/v1/admin/roles', ['name' => 'X'], $this->auth($pmToken))->assertForbidden();
        $this->getJson('/api/v1/admin/staff', $this->auth($customerToken))->assertForbidden();
        $this->getJson('/api/v1/admin/staff')->assertUnauthorized();

        // Hồ sơ cá nhân: sửa tên/phone, trùng phone bị chặn.
        $other = User::factory()->create(['phone' => '0909998887']);
        $this->patchJson('/api/v1/admin/profile', [
            'name' => 'PM Mới', 'phone' => '+84901112223',
        ], $this->auth($pmToken))->assertOk()
            ->assertJsonPath('data.name', 'PM Mới')
            ->assertJsonPath('data.phone', '0901112223');
        $this->patchJson('/api/v1/admin/profile', [
            'phone' => '0909998887',
        ], $this->auth($pmToken))->assertUnprocessable()->assertJsonValidationErrors('phone');

        // Đổi mật khẩu thu hồi phiên khác, giữ phiên hiện tại.
        $otherToken = $pm->createToken('other')->plainTextToken;
        $pm->forceFill(['password' => Hash::make('OldPass123')])->save();
        $this->postJson('/api/v1/auth/change-password', [
            'current_password' => 'OldPass123',
            'new_password' => 'NewPass456', 'new_password_confirmation' => 'NewPass456',
        ], $this->auth($pmToken))->assertOk();
        $this->getJson('/api/v1/admin/me', $this->auth($otherToken))->assertUnauthorized();
        $this->getJson('/api/v1/admin/me', $this->auth($pmToken))->assertOk()
            ->assertJsonPath('data.name', 'PM Mới');
    }
}
