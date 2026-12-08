<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OrderCollection;
use App\Http\Resources\V1\ProductResource;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SellerController extends Controller
{
    public function dashboard(Request $request)
    {
        return response()->json(['data' => [
            'products' => Product::ownedBy($request->user())->count(), 'orders' => Order::ownedBy($request->user())->count(),
            'pendingOrders' => Order::ownedBy($request->user())->whereIn('fulfillment_status', ['unfulfilled', 'processing'])->count(),
            'lowStock' => Product::ownedBy($request->user())->where('stock_quantity', '<=', 5)->count(),
            'paidSales' => number_format((float) Order::ownedBy($request->user())->where('payment_status', 'paid')->sum('total'), 2, '.', ''),
            'recentOrders' => (new OrderCollection(Order::with(['user', 'items'])->ownedBy($request->user())->latest('id')->limit(5)->get()))->resolve(),
        ]]);
    }

    public function categories()
    {
        return response()->json(['data' => Category::orderBy('name')->get(['id', 'name'])]);
    }

    public function products(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:100']);
        $search = $data['search'] ?? '';

        return ProductResource::collection(Product::with(['category', 'images', 'seller'])->ownedBy($request->user())
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderByDesc('id')->paginate(15)->withQueryString());
    }

    public function product(Request $request, Product $product)
    {
        abort_unless($product->seller_id === $request->user()->id, 403);
        Gate::authorize('update', $product);

        return new ProductResource($product->load(['category', 'images', 'seller']));
    }

    public function saveProduct(Request $request, ?Product $product = null)
    {
        $product ??= new Product;
        if ($product->exists) {
            abort_unless($product->seller_id === $request->user()->id, 403);
        }
        if ($product->exists) {
            Gate::authorize('update', $product);
        }
        abort_if($request->exists('seller_id') || $request->exists('sellerId'), 403, 'Assign ownership through the Laravel admin panel.');
        $owner = $product->exists ? $product->seller_id : $request->user()->id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('products')->ignore($product->id)],
            'category_id' => 'required|integer|exists:categories,id',
            'description' => 'required|string|max:255', 'date' => 'required|date',
            'price' => 'required|numeric|min:0|max:99999999.99',
            'offer_price' => 'required|numeric|min:0|lte:price|max:99999999.99',
            'stock_quantity' => 'required|integer|min:0|max:2147483647',
            'image_url' => ['nullable', 'string', 'max:255', 'regex:~^(https?://|/(?!/))~'],
        ]);
        $created = ! $product->exists;
        DB::transaction(function () use ($product, $data, $request, $owner) {
            $product->fill(collect($data)->except('image_url')->all());
            $product->seller_id = $owner;
            $product->save();
            if ($request->filled('image_url')) {
                $image = $product->images()->orderBy('id')->first();
                if ($image) {
                    $image->update(['url' => $data['image_url']]);
                } else {
                    $product->images()->create(['url' => $data['image_url']]);
                }
            }
        });

        return (new ProductResource($product->load(['category', 'images', 'seller'])))->response()->setStatusCode($created ? 201 : 200);
    }

    public function orders(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:100',
            'fulfillment' => ['nullable', Rule::in(['unfulfilled', 'processing', 'shipped', 'delivered', 'cancelled'])]]);
        $search = $data['search'] ?? '';
        $query = Order::with(['user', 'items', 'address'])->ownedBy($request->user())
            ->when(! empty($data['fulfillment']), fn ($query) => $query->where('fulfillment_status', $data['fulfillment']))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->whereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
                if (ctype_digit($search)) {
                    $query->orWhere('id', $search);
                }
            }));

        return new OrderCollection($query->orderByDesc('id')->paginate(15)->withQueryString());
    }
}
