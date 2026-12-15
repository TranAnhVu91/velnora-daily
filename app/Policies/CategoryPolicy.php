<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('categories.manage') || $user->hasPermissionTo('products.view');
    }

    public function view(User $user, Category $category): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('categories.manage');
    }

    public function update(User $user, Category $category): bool
    {
        return $user->hasPermissionTo('categories.manage');
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->hasPermissionTo('categories.manage');
    }

    public function restore(User $user, Category $category): bool
    {
        return $user->hasPermissionTo('categories.manage');
    }
}
