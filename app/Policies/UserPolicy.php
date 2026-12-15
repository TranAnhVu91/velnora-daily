<?php

namespace App\Policies;

use App\Models\User;

/**
 * Quản trị khách hàng (Giai đoạn 7): customers.view để xem,
 * customers.update để sửa/khóa/mở khóa/xóa mềm/khôi phục/gửi reset.
 * Chỉ áp dụng cho tài khoản có role Customer — nhân sự quản trị qua
 * mục Nhân viên (Giai đoạn 8, users.manage), không qua mục khách hàng.
 */
class UserPolicy
{
    public function viewAnyCustomer(User $user): bool
    {
        return $user->hasPermissionTo('customers.view');
    }

    public function viewCustomer(User $user, ?User $customer = null): bool
    {
        return $user->hasPermissionTo('customers.view');
    }

    public function updateCustomer(User $user, ?User $customer = null): bool
    {
        return $user->hasPermissionTo('customers.update');
    }

    public function deleteCustomer(User $user, ?User $customer = null): bool
    {
        return $user->hasPermissionTo('customers.update');
    }

    public function restoreCustomer(User $user, ?User $customer = null): bool
    {
        return $user->hasPermissionTo('customers.update');
    }

    // ---- Nhân viên (Giai đoạn 8): users.manage ----
    public function viewAnyStaff(User $user): bool
    {
        return $user->hasPermissionTo('users.manage');
    }

    public function viewStaff(User $user, ?User $staff = null): bool
    {
        return $user->hasPermissionTo('users.manage');
    }

    public function manageStaff(User $user, ?User $staff = null): bool
    {
        return $user->hasPermissionTo('users.manage');
    }
}
