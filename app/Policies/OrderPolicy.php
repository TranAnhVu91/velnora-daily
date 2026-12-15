<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Quyền đơn hàng theo RBAC: orders.view xem, orders.update chuyển trạng thái/
 * ghi nhận thanh toán, orders.cancel hủy đơn. Super Admin có mọi quyền.
 */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('orders.view');
    }

    public function view(User $user, ?Order $order = null): bool
    {
        return $user->hasPermissionTo('orders.view');
    }

    public function update(User $user, ?Order $order = null): bool
    {
        return $user->hasPermissionTo('orders.update');
    }

    public function cancel(User $user, ?Order $order = null): bool
    {
        return $user->hasPermissionTo('orders.cancel');
    }
}
