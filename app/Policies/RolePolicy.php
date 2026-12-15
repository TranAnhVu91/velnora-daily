<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

/**
 * Vai trò & phân quyền (Giai đoạn 8): roles.manage.
 * Quy tắc chống tự nâng quyền / bảo vệ Super Admin nằm ở
 * StaffRbacService, kiểm tra thêm trong controller.
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        // Nhân viên cần xem danh sách vai trò để gán khi quản lý nhân viên.
        return $user->hasPermissionTo('roles.manage') || $user->hasPermissionTo('users.manage');
    }

    public function view(User $user, ?Role $role = null): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('roles.manage');
    }

    public function update(User $user, ?Role $role = null): bool
    {
        return $user->hasPermissionTo('roles.manage');
    }

    public function delete(User $user, ?Role $role = null): bool
    {
        return $user->hasPermissionTo('roles.manage');
    }
}
