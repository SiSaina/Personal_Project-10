<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('scopes Admin to their own seller catalogue but keeps Laravel admin access to all products', function () {
    $admin = User::create(['name' => 'Dara', 'email' => 'dara@channel.test', 'password' => 'test-password', 'role_id' => Role::create(['role_type' => 'Admin'])->id]);
    $seller = User::create(['name' => 'Lina', 'email' => 'lina@channel.test', 'password' => 'test-password', 'role_id' => Role::create(['role_type' => 'Employee'])->id]);
    $body = ['category_id' => Category::create(['name' => 'Audio'])->id, 'description' => 'Test', 'price' => 100, 'offer_price' => 80, 'stock_quantity' => 5, 'date' => '2026-12-08'];
    $owned = Product::create(['name' => 'Dara headphones', 'seller_id' => $admin->id, ...$body]);
    $foreign = Product::create(['name' => 'Lina speaker', 'seller_id' => $seller->id, ...$body]);
    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/seller/products')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $owned->id);
    $this->getJson('/api/v1/seller/dashboard')->assertOk()->assertJsonPath('data.products', 1);
    $this->getJson('/api/v1/seller/products/'.$foreign->id)->assertForbidden();
    $this->putJson('/api/v1/seller/products/'.$foreign->id, ['name' => 'Hijacked', ...$body])->assertForbidden();
    $this->putJson('/api/v1/seller/products/'.$owned->id, ['name' => $owned->name, 'seller_id' => $seller->id, ...$body])->assertForbidden();
    $this->actingAs($admin, 'web');
    $this->get('/admin/products')->assertOk()->assertSee('Dara headphones')->assertSee('Lina speaker');
    $this->put('/admin/products/'.$foreign->id, ['name' => 'Admin edited speaker', 'seller_id' => $admin->id, ...$body])->assertRedirect('/admin/products');
    $this->assertDatabaseHas('products', ['id' => $foreign->id, 'seller_id' => $admin->id, 'name' => 'Admin edited speaker']);
});

it('publishes only the seller display identity on shop product responses', function () {
    $seller = User::create(['name' => 'Lina', 'email' => 'private@channel.test', 'password' => 'test-password', 'role_id' => Role::create(['role_type' => 'Employee'])->id]);
    $product = Product::create(['name' => 'Speaker', 'seller_id' => $seller->id, 'category_id' => Category::create(['name' => 'Audio'])->id, 'description' => 'Test', 'price' => 100, 'offer_price' => 80, 'date' => '2026-12-08']);
    $this->getJson('/api/v1/products')->assertOk()->assertJsonPath('data.0.sellerName', 'Lina')->assertDontSee('private@channel.test');
    $this->getJson('/api/v1/products/'.$product->id)->assertOk()->assertJsonPath('data.sellerName', 'Lina')->assertDontSee('private@channel.test');
});
