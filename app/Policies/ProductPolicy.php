<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function before(User $user): ?bool
    {
        return $user->role?->role_type === 'Admin' ? true : null;
    }

    public function update(User $user, Product $product): bool
    {
        return $user->role?->role_type === 'Employee' && $product->seller_id === $user->id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product);
    }
}
