<?php

namespace App\Policies;

use App\Models\Inventory;
use App\Models\User;

/**
 * Quyền tồn kho theo RBAC (User::hasPermissionTo), không theo tên role:
 * - inventory.view: xem tồn/dashboard/cảnh báo/lịch sử sổ cái
 * - inventory.manage: kho hàng (CRUD), nhập/xuất/hỏng/hoàn hàng,
 *   reorder_point, đối soát sổ cái (reconcile)
 * - inventory.adjust: điều chỉnh kiểm kê (delta/set)
 * - inventory.transfer: chuyển kho
 * (Super Admin có mọi quyền theo cơ chế RBAC sẵn có.)
 */
class InventoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('inventory.view');
    }

    public function view(User $user, ?Inventory $inventory = null): bool
    {
        return $user->hasPermissionTo('inventory.view');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('inventory.manage');
    }

    public function adjust(User $user): bool
    {
        return $user->hasPermissionTo('inventory.adjust');
    }

    public function transfer(User $user): bool
    {
        return $user->hasPermissionTo('inventory.transfer');
    }

    /** Đối soát sổ cái chỉ đọc nhưng nhạy cảm: cần inventory.manage. */
    public function reconcile(User $user): bool
    {
        return $user->hasPermissionTo('inventory.manage');
    }
}
