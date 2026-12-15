<?php

namespace App\Policies;

use App\Models\Collection;
use App\Models\User;

class CollectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('collections.manage') || $user->hasPermissionTo('products.view');
    }

    public function view(User $user, Collection $collection): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('collections.manage');
    }

    public function update(User $user, Collection $collection): bool
    {
        return $user->hasPermissionTo('collections.manage');
    }

    public function delete(User $user, Collection $collection): bool
    {
        return $user->hasPermissionTo('collections.manage');
    }

    public function restore(User $user, Collection $collection): bool
    {
        return $user->hasPermissionTo('collections.manage');
    }
}
