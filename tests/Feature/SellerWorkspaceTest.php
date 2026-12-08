<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function workspaceAccount(string $role): User
{
    return User::create(['name' => $role, 'email' => strtolower($role).'@workspace.test',
        'password' => 'test-password', 'role_id' => Role::firstOrCreate(['role_type' => $role])->id]);
}

function workspaceProductData(): array
{
    return ['name' => 'Studio headphones', 'description' => 'Comfortable everyday headphones',
        'category_id' => Category::firstOrCreate(['name' => 'Audio'])->id, 'price' => 120,
        'offer_price' => 99, 'stock_quantity' => 7, 'date' => '2026-12-08', 'image_url' => '/catalogue/bose_headphone_image.png'];
}

it('requires staff access to read or change seller records', function () {
    $this->getJson('/api/v1/seller/dashboard')->assertUnauthorized();
    $this->postJson('/api/v1/seller/products', [])->assertUnauthorized();
    $this->postJson('/api/v1/products', [])->assertUnauthorized();
    Sanctum::actingAs(workspaceAccount('Customer'));
    foreach (['dashboard', 'products', 'categories', 'orders'] as $path) {
        $this->getJson('/api/v1/seller/'.$path)->assertForbidden();
    }
    $this->postJson('/api/v1/seller/products', [])->assertForbidden();
    $this->postJson('/api/v1/products', [])->assertForbidden();
});

it('lets employees create search and edit products with price and stock validation', function () {
    Sanctum::actingAs(workspaceAccount('Employee'));
    $data = workspaceProductData();
    $this->postJson('/api/v1/seller/products', $data)->assertCreated()->assertJsonPath('data.stockQuantity', 7);
    $product = Product::firstOrFail();
    $this->getJson('/api/v1/seller/products?search=Studio')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/seller/products?search=missing')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/seller/categories')->assertOk()->assertJsonPath('data.0.name', 'Audio');
    $this->getJson('/api/v1/seller/products/'.$product->id)->assertOk()->assertJsonPath('data.images.0.url', $data['image_url']);
    $this->putJson('/api/v1/seller/products/'.$product->id, [...$data, 'stock_quantity' => 12])->assertOk();
    $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 12]);
    $this->putJson('/api/v1/seller/products/'.$product->id, [...$data, 'offer_price' => 200])->assertUnprocessable();
    $this->putJson('/api/v1/seller/products/'.$product->id, [...$data, 'stock_quantity' => -1])->assertUnprocessable();
    $this->assertDatabaseCount('images', 1);
});

it('shows real order metrics and enforces existing delivery transitions', function () {
    Mail::fake();
    $buyer = workspaceAccount('Customer');
    $order = Order::create(['user_id' => $buyer->id, 'subtotal' => 100, 'total' => 100,
        'payment_status' => 'paid', 'placed_at' => now()]);
    $admin = workspaceAccount('Admin');
    $product = Product::create(collect(workspaceProductData())->except('image_url')->all() + ['seller_id' => $admin->id]);
    $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'unit_price' => 100, 'quantity' => 1, 'line_total' => 100]);
    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/seller/dashboard')->assertOk()->assertJsonPath('data.orders', 1)
        ->assertJsonPath('data.paidSales', '100.00')->assertJsonPath('data.recentOrders.0.id', $order->id);
    $this->getJson('/api/v1/seller/orders?search='.$order->id)->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/seller/orders/'.$order->id)->assertOk()->assertJsonPath('data.user.email', $buyer->email);
    $this->patchJson('/api/v1/seller/orders/'.$order->id, ['fulfillmentStatus' => 'delivered'])->assertUnprocessable();
    $this->patchJson('/api/v1/seller/orders/'.$order->id, ['fulfillmentStatus' => 'processing'])->assertOk();
    $this->patchJson('/api/v1/seller/orders/'.$order->id, ['fulfillmentStatus' => 'shipped'])->assertOk();
    expect($order->fresh()->shipped_at)->not->toBeNull();
    $this->getJson('/api/v1/seller/orders?fulfillment=unfulfilled')->assertOk()->assertJsonCount(0, 'data');
});
