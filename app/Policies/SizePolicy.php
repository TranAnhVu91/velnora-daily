<?php

namespace App\Policies;

use App\Models\Size;
use App\Models\User;

class SizePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('sizes.manage') || $user->hasPermissionTo('products.view');
    }

    public function view(User $user, Size $size): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('sizes.manage');
    }

    public function update(User $user, Size $size): bool
    {
        return $user->hasPermissionTo('sizes.manage');
    }

    public function delete(User $user, Size $size): bool
    {
        return $user->hasPermissionTo('sizes.manage');
    }
}
