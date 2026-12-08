<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Closure;
use Illuminate\Http\Request;

class RequireSellerOrderOwnership
{
    public function handle(Request $request, Closure $next)
    {
        $order = $request->route('order');
        abort_unless(Order::whereKey($order instanceof Order ? $order->id : $order)->ownedBy($request->user())->exists(), 403,
            'This order is not part of your seller workspace. Use the Laravel admin panel for whole-store management.');

        return $next($request);
    }
}
