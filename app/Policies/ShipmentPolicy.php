<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

/** Vận chuyển thủ công (chưa tích hợp đơn vị vận chuyển thật): shipping.manage. */
class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('shipping.manage');
    }

    public function view(User $user, ?Shipment $shipment = null): bool
    {
        return $user->hasPermissionTo('shipping.manage');
    }

    public function update(User $user, ?Shipment $shipment = null): bool
    {
        return $user->hasPermissionTo('shipping.manage');
    }
}
