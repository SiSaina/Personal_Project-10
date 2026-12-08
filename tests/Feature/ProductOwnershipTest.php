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

function ownerAccount(string $name, string $role = 'Employee'): User
{
    return User::create(['name' => $name, 'email' => $name.'@owner.test', 'password' => 'test-password',
        'role_id' => Role::firstOrCreate(['role_type' => $role])->id]);
}

function ownerProduct(User $user, string $name = 'Headphones'): Product
{
    return Product::create(['seller_id' => $user->id, 'name' => $name,
        'category_id' => Category::firstOrCreate(['name' => 'Audio'])->id, 'description' => 'Test',
        'price' => 100, 'offer_price' => 80, 'stock_quantity' => 5, 'date' => '2026-12-08']);
}

it('only shows a sellers own products and blocks other sellers on both APIs', function () {
    $one = ownerAccount('one');
    $two = ownerAccount('two');
    $product = ownerProduct($one);
    $foreign = ownerProduct($two, 'Other product');
    $unassigned = ownerProduct($one, 'Unassigned');
    $unassigned->update(['seller_id' => null]);
    Sanctum::actingAs($one);
    $this->getJson('/api/v1/seller/products')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.sellerId', $one->id);
    $this->getJson('/api/v1/seller/dashboard')->assertOk()->assertJsonPath('data.products', 1);
    foreach ([$foreign, $unassigned] as $blocked) {
        $this->getJson('/api/v1/seller/products/'.$blocked->id)->assertForbidden();
        $this->putJson('/api/v1/seller/products/'.$blocked->id, [])->assertForbidden();
        $this->patchJson('/api/v1/products/'.$blocked->id, ['price' => 1])->assertForbidden();
    }
    $this->patchJson('/api/v1/products/'.$product->id, ['price' => 120])->assertOk();
    $this->getJson('/api/v1/products/'.$foreign->id)->assertOk(); // Storefront remains public.
});

it('assigns new products to the creator and prevents ownership spoofing and role escalation', function () {
    $seller = ownerAccount('seller');
    $other = ownerAccount('other');
    Sanctum::actingAs($seller);
    $body = ['name' => 'New item', 'category_id' => Category::create(['name' => 'Cameras'])->id,
        'description' => 'A camera', 'date' => '2026-12-08', 'price' => 100, 'offer_price' => 80, 'stock_quantity' => 5];
    $this->postJson('/api/v1/seller/products', $body)->assertCreated()->assertJsonPath('data.sellerId', $seller->id);
    $this->postJson('/api/v1/products', [...$body, 'name' => 'Other new item'])->assertCreated()->assertJsonPath('data.sellerId', $seller->id);
    $this->postJson('/api/v1/seller/products', [...$body, 'name' => 'Spoof', 'seller_id' => $other->id])->assertForbidden();
    $this->postJson('/api/v1/products', [...$body, 'name' => 'Spoof legacy', 'sellerId' => $other->id])->assertForbidden();
    $this->patchJson('/api/v1/products/1', ['seller_id' => $other->id])->assertForbidden();
    $this->getJson('/api/v1/seller/sellers')->assertNotFound();
    $this->patchJson('/api/v1/users/'.$seller->id, ['role_id' => 1])->assertForbidden();
    $this->postJson('/api/v1/roles', ['role_type' => 'Admin'])->assertForbidden();
});

it('protects images including reassignment and mixed bulk requests', function () {
    $one = ownerAccount('one');
    $two = ownerAccount('two');
    $owned = ownerProduct($one);
    $foreign = ownerProduct($two, 'Other product');
    $image = $foreign->images()->create(['url' => '/other.png']);
    $ownImage = $owned->images()->create(['url' => '/own.png']);
    $this->postJson('/api/v1/images/bulk', [])->assertUnauthorized();
    Sanctum::actingAs($one);
    $this->postJson('/api/v1/images', ['productId' => $foreign->id, 'url' => '/hack.png'])->assertForbidden();
    $this->patchJson('/api/v1/images/'.$image->id, ['url' => '/hack.png'])->assertForbidden();
    $this->patchJson('/api/v1/images/'.$ownImage->id, ['productId' => $foreign->id])->assertForbidden();
    $this->postJson('/api/v1/images/bulk', [['productId' => $owned->id, 'url' => '/ok.png'], ['productId' => $foreign->id, 'url' => '/hack.png']])->assertForbidden();
    $this->assertDatabaseCount('images', 2);
});

it('lets admin see all assign products transfer ownership and retain access', function () {
    $seller = ownerAccount('seller');
    $other = ownerAccount('other');
    $admin = ownerAccount('admin', 'Admin');
    $customer = ownerAccount('buyer', 'Customer');
    $product = ownerProduct($seller);
    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/seller/products')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/seller/sellers')->assertNotFound();
    $this->patchJson('/api/v1/products/'.$product->id, ['sellerId' => $other->id])->assertOk()->assertJsonPath('data.sellerId', $other->id);
    $this->patchJson('/api/v1/products/'.$product->id, ['seller_id' => $customer->id])->assertUnprocessable();
    $this->getJson('/api/v1/seller/products/'.$product->id)->assertForbidden();
    Sanctum::actingAs($seller);
    $this->patchJson('/api/v1/products/'.$product->id, ['price' => 1])->assertForbidden();
    Sanctum::actingAs($other);
    $this->patchJson('/api/v1/products/'.$product->id, ['price' => 110])->assertOk();
});

it('prevents foreign and mixed order updates from changing another sellers stock', function () {
    Mail::fake();
    $one = ownerAccount('one');
    $two = ownerAccount('two');
    $buyer = ownerAccount('buyer', 'Customer');
    $owned = ownerProduct($one);
    $foreign = ownerProduct($two, 'Other product');
    $order = Order::create(['user_id' => $buyer->id, 'subtotal' => 160, 'total' => 160, 'placed_at' => now()]);
    foreach ([$owned, $foreign] as $p) {
        $order->items()->create(['product_id' => $p->id, 'product_name' => $p->name, 'unit_price' => 80, 'quantity' => 1, 'line_total' => 80]);
    }
    Sanctum::actingAs($one);
    $this->getJson('/api/v1/seller/orders')->assertOk()->assertJsonCount(0, 'data');
    $this->patchJson('/api/v1/orders/'.$order->id, ['fulfillmentStatus' => 'cancelled'])->assertForbidden();
    $this->getJson('/api/v1/seller/orders/'.$order->id)->assertForbidden();
    expect($foreign->fresh()->stock_quantity)->toBe(5);
    Sanctum::actingAs(ownerAccount('admin', 'Admin'));
    $this->patchJson('/api/v1/orders/'.$order->id, ['fulfillmentStatus' => 'cancelled'])->assertOk();
    expect($foreign->fresh()->stock_quantity)->toBe(6);
});

it('allows a seller to manage an order entirely made of their products', function () {
    Mail::fake();
    $seller = ownerAccount('seller');
    $buyer = ownerAccount('buyer', 'Customer');
    $product = ownerProduct($seller);
    $order = Order::create(['user_id' => $buyer->id, 'subtotal' => 80, 'total' => 80, 'placed_at' => now()]);
    $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'unit_price' => 80, 'quantity' => 1, 'line_total' => 80]);
    Sanctum::actingAs($seller);
    $this->getJson('/api/v1/seller/orders')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/seller/orders/'.$order->id)->assertOk();
    $this->patchJson('/api/v1/seller/orders/'.$order->id, ['fulfillmentStatus' => 'processing'])->assertOk();
});
