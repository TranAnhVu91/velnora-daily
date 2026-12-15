<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warehouse;

/** Xem kho: inventory.view; tạo/sửa/xóa/khôi phục kho: inventory.manage. */
class WarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('inventory.view');
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        return $user->hasPermissionTo('inventory.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('inventory.manage');
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $user->hasPermissionTo('inventory.manage');
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $user->hasPermissionTo('inventory.manage');
    }

    public function restore(User $user, Warehouse $warehouse): bool
    {
        return $user->hasPermissionTo('inventory.manage');
    }
}
