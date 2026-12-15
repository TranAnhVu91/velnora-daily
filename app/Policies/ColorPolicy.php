<?php

namespace App\Policies;

use App\Models\Color;
use App\Models\User;

class ColorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('colors.manage') || $user->hasPermissionTo('products.view');
    }

    public function view(User $user, Color $color): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('colors.manage');
    }

    public function update(User $user, Color $color): bool
    {
        return $user->hasPermissionTo('colors.manage');
    }

    public function delete(User $user, Color $color): bool
    {
        return $user->hasPermissionTo('colors.manage');
    }
}
