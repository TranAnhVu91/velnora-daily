<?php

namespace App\Policies;

use App\Models\Coupon;
use App\Models\User;

/** Mã giảm giá: coupons.manage cho mọi thao tác quản trị. */
class CouponPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('coupons.manage');
    }

    public function view(User $user, ?Coupon $coupon = null): bool
    {
        return $user->hasPermissionTo('coupons.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('coupons.manage');
    }

    public function update(User $user, ?Coupon $coupon = null): bool
    {
        return $user->hasPermissionTo('coupons.manage');
    }

    public function delete(User $user, ?Coupon $coupon = null): bool
    {
        return $user->hasPermissionTo('coupons.manage');
    }

    public function restore(User $user, ?Coupon $coupon = null): bool
    {
        return $user->hasPermissionTo('coupons.manage');
    }
}
