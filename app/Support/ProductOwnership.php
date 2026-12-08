<?php

namespace App\Support;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductOwnership
{
    public static function owner(Request $request, ?Product $product = null): ?int
    {
        $key = $request->exists('sellerId') ? 'sellerId' : 'seller_id';
        if ($request->exists($key)) {
            abort_unless($request->user()->role?->role_type === 'Admin', 403, 'Only Admin can assign product ownership.');
            $data = $request->validate([$key => 'nullable|integer|exists:users,id']);
            if ($data[$key] === null) {
                return null;
            }
            $seller = User::findOrFail($data[$key]);
            if (! in_array($seller->role?->role_type, ['Admin', 'Employee'], true)) {
                throw ValidationException::withMessages([$key => 'Choose an Admin or Employee account.']);
            }

            return $seller->id;
        }

        return $product?->exists ? $product->seller_id : $request->user()->id;
    }
}
