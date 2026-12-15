<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

/** Thanh toán: payments.view xem giao dịch, payments.refund ghi nhận hoàn tiền thủ công. */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('payments.view');
    }

    public function view(User $user, ?Payment $payment = null): bool
    {
        return $user->hasPermissionTo('payments.view');
    }

    public function refund(User $user, ?Payment $payment = null): bool
    {
        return $user->hasPermissionTo('payments.refund');
    }
}
