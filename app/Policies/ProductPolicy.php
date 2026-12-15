<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * Quyền dựa trên RBAC hiện có (User::hasPermissionTo), không dựa trên tên role:
 * Admin không mặc nhiên toàn quyền — thiếu permission là bị chặn.
 * (Ngoại lệ có sẵn trong RBAC: Super Admin có mọi quyền.)
 */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('products.view');
    }

    public function view(User $user, Product $product): bool
    {
        return $user->hasPermissionTo('products.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('products.create');
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasPermissionTo('products.update');
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->hasPermissionTo('products.delete');
    }

    public function restore(User $user, Product $product): bool
    {
        return $user->hasPermissionTo('products.restore');
    }

    public function manageVariants(User $user, ?Product $product = null): bool
    {
        return $user->hasPermissionTo('products.manage_variants');
    }

    public function manageImages(User $user, ?Product $product = null): bool
    {
        return $user->hasPermissionTo('products.manage_images');
    }

    public function viewInventory(User $user, ?Product $product = null): bool
    {
        return $user->hasPermissionTo('inventory.view');
    }
}
