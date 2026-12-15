<?php

namespace App\Policies;

use App\Models\ProductReview;
use App\Models\User;

/** Kiểm duyệt đánh giá theo RBAC reviews.moderate (Product Manager, Customer Support, Admin...). */
class ProductReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('reviews.moderate');
    }

    public function view(User $user, ?ProductReview $review = null): bool
    {
        return $user->hasPermissionTo('reviews.moderate');
    }

    public function moderate(User $user, ?ProductReview $review = null): bool
    {
        return $user->hasPermissionTo('reviews.moderate');
    }
}
