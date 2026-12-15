<?php

namespace App\Policies;

use App\Models\ShippingMethod;
use App\Models\User;

/** Phương thức giao hàng + phí dự kiến: shipping.manage. */
class ShippingMethodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('shipping.manage') || $user->hasPermissionTo('orders.view');
    }

    public function view(User $user, ?ShippingMethod $method = null): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('shipping.manage');
    }

    public function update(User $user, ?ShippingMethod $method = null): bool
    {
        return $user->hasPermissionTo('shipping.manage');
    }

    public function delete(User $user, ?ShippingMethod $method = null): bool
    {
        return $user->hasPermissionTo('shipping.manage');
    }
}
