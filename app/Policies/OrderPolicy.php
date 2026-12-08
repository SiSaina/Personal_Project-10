<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function update(User $user, Order $order): bool
    {
        if ($user->role?->role_type === 'Admin') {
            return true;
        }

        return $user->role?->role_type === 'Employee'
            && Order::whereKey($order->id)->manageableBy($user)->exists();
    }
}
