<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PersonalShoppingController extends Controller
{
    public function carts(Request $request)
    {
        $carts = DB::table('saved_carts')->where('user_id', $request->user()->id)->orderByDesc('id')->get();

        return response()->json(['data' => $carts->map(fn ($cart) => [
            'id' => $cart->id, 'name' => $cart->name, 'items' => json_decode($cart->items, true),
        ])]);
    }

    public function saveCart(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'items' => 'required|array|min:1|max:100', 'items.*' => 'required|integer|min:1|max:100']);
        foreach (array_keys($data['items']) as $id) {
            abort_unless(ctype_digit((string) $id) && Product::whereKey($id)->exists(), 422, 'A saved cart product is invalid.');
        }
        $id = DB::table('saved_carts')->insertGetId([
            'user_id' => $request->user()->id, 'name' => $data['name'],
            'items' => json_encode($data['items'], JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['data' => ['id' => $id, ...$data]], 201);
    }

    public function history(Request $request)
    {
        $products = Product::with('images')->join('browsing_history', 'products.id', '=', 'browsing_history.product_id')
            ->where('browsing_history.user_id', $request->user()->id)->orderByDesc('browsing_history.viewed_at')
            ->select('products.*')->limit(20)->get();

        return ProductResource::collection($products);
    }

    public function viewed(Request $request, Product $product)
    {
        DB::table('browsing_history')->updateOrInsert(
            ['user_id' => $request->user()->id, 'product_id' => $product->id], ['viewed_at' => now()]
        );

        return response()->noContent();
    }

    public function sessions(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        $current = $token instanceof \Laravel\Sanctum\PersonalAccessToken ? $token->getKey() : null;

        return response()->json(['data' => $request->user()->tokens()->latest('id')->get()->map(fn ($token) => [
            'id' => $token->id, 'name' => $token->name, 'current' => $token->id === $current,
            'lastUsedAt' => $token->last_used_at?->toISOString(),
        ])]);
    }

    public function revokeSession(Request $request, int $id)
    {
        $request->user()->tokens()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
