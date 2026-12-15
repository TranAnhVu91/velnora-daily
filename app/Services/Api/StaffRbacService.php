<?php

namespace App\Services\Api;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Quy tắc bảo mật Staff & RBAC (Giai đoạn 8). Mọi kiểm tra ở backend,
 * không tin role/permission ID frontend gửi lên:
 *
 * - Không tự nâng quyền / tự sửa vai trò của chính mình.
 * - Chỉ Super Admin mới cấp, sửa, khóa, xóa tài khoản Super Admin.
 * - Không khóa/xóa/hạ quyền Super Admin active cuối cùng.
 * - Người không phải Super Admin không gán vai trò/quyền vượt quyền
 *   hiệu lực của chính mình.
 * - Vai trò Customer không gán qua mục Nhân viên (khách hàng quản trị
 *   ở mục Khách hàng, Giai đoạn 7).
 */
class StaffRbacService
{
    public const SUPER_ADMIN = 'Super Admin';

    public const CUSTOMER = 'Customer';

    /** Vai trò hệ thống seed sẵn: không xóa, không đổi tên qua API. */
    public const SYSTEM_ROLES = [
        'Super Admin', 'Admin', 'Product Manager', 'Order Manager',
        'Inventory Manager', 'Customer Support', 'Customer',
    ];

    /** Vai trò bất biến hoàn toàn qua API (kể cả ma trận quyền). */
    public const IMMUTABLE_ROLES = ['Super Admin', 'Customer'];

    public function isSuperAdmin(User $user): bool
    {
        return $user->hasRole(self::SUPER_ADMIN);
    }

    /** Quyền hiệu lực (trực tiếp + qua vai trò); Super Admin có mọi quyền. */
    public function effectivePermissions(User $user): Collection
    {
        if ($this->isSuperAdmin($user)) {
            return Permission::pluck('name');
        }

        return $user->roles()->with('permissions')->get()
            ->flatMap(fn (Role $r) => $r->permissions->pluck('name'))
            ->merge($user->permissions()->pluck('name'))
            ->unique()->values();
    }

    /**
     * Kiểm tra tập vai trò sắp gán cho nhân viên.
     *
     * @param  int[]  $roleIds
     * @return Collection<int, Role>
     */
    public function assertAssignableRoles(User $actor, array $roleIds): Collection
    {
        $roles = Role::whereIn('id', $roleIds)->with('permissions')->get();
        if ($roles->count() !== count(array_unique($roleIds))) {
            throw ValidationException::withMessages([
                'role_ids' => ['Có vai trò không tồn tại. Vui lòng tải lại danh sách vai trò.'],
            ]);
        }
        if ($roles->contains('name', self::CUSTOMER)) {
            throw ValidationException::withMessages([
                'role_ids' => ['Không gán vai trò Customer qua mục Nhân viên. Khách hàng được quản trị ở mục Khách hàng.'],
            ]);
        }
        if (! $this->isSuperAdmin($actor)) {
            if ($roles->contains('name', self::SUPER_ADMIN)) {
                throw new HttpException(403, 'Chỉ Super Admin mới có thể cấp vai trò Super Admin.');
            }
            $this->assertPermissionsWithinActor($actor, $roles->flatMap(fn (Role $r) => $r->permissions->pluck('name')));
        }

        return $roles;
    }

    /**
     * Kiểm tra tập permission sắp gán cho một vai trò.
     *
     * @param  int[]  $permissionIds
     * @return Collection<int, Permission>
     */
    public function assertAssignablePermissions(User $actor, array $permissionIds): Collection
    {
        $permissions = Permission::whereIn('id', $permissionIds)->get();
        if ($permissions->count() !== count(array_unique($permissionIds))) {
            throw ValidationException::withMessages([
                'permission_ids' => ['Có quyền không tồn tại. Vui lòng tải lại ma trận phân quyền.'],
            ]);
        }
        if (! $this->isSuperAdmin($actor)) {
            $this->assertPermissionsWithinActor($actor, $permissions->pluck('name'));
        }

        return $permissions;
    }

    /** Chặn thao tác ghi lên tài khoản Super Admin khi người thao tác không phải Super Admin. */
    public function assertCanManageTarget(User $actor, User $target): void
    {
        if ($target->hasRole(self::SUPER_ADMIN) && ! $this->isSuperAdmin($actor)) {
            throw new HttpException(403, 'Chỉ Super Admin mới có thể sửa, khóa hoặc xóa tài khoản Super Admin.');
        }
    }

    /**
     * Chặn khóa/xóa/hạ quyền khi target là Super Admin active cuối cùng.
     * Gọi trước khi target mất trạng thái active hoặc mất vai trò Super Admin.
     */
    public function assertNotLastActiveSuperAdmin(User $target): void
    {
        if (! $target->hasRole(self::SUPER_ADMIN) || $target->status !== 'active' || $target->trashed()) {
            return;
        }
        $activeSuperAdmins = User::query()
            ->where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->where('roles.name', self::SUPER_ADMIN))
            ->count();
        if ($activeSuperAdmins <= 1) {
            throw ValidationException::withMessages([
                'staff' => ['Đây là Super Admin đang hoạt động cuối cùng. Hãy cấp vai trò Super Admin cho nhân viên khác trước khi khóa, xóa hoặc hạ quyền tài khoản này.'],
            ]);
        }
    }

    private function assertPermissionsWithinActor(User $actor, Collection $permissionNames): void
    {
        $exceeding = $permissionNames->unique()->diff($this->effectivePermissions($actor));
        if ($exceeding->isNotEmpty()) {
            throw new HttpException(403, 'Không thể gán quyền vượt quá quyền của bạn: '.$exceeding->implode(', ').'.');
        }
    }
}
