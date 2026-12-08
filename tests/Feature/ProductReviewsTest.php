<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('allows public review reads for only the requested product and protects writes', function () {
    $category = Category::create(['name' => 'Audio']);
    $data = ['category_id' => $category->id, 'description' => 'Test headphones', 'price' => 100, 'offer_price' => 80, 'date' => '2026-12-08'];
    $product = Product::create(['name' => 'Headphones', ...$data]);
    $other = Product::create(['name' => 'Earbuds', ...$data]);
    $user = User::create(['name' => 'Rita', 'email' => 'rita@example.test', 'password' => 'test-password',
        'role_id' => Role::create(['role_type' => 'Customer'])->id]);
    Review::create(['user_id' => $user->id, 'product_id' => $product->id, 'rating' => 4, 'comment' => 'Clear sound']);
    Review::create(['user_id' => $user->id, 'product_id' => $other->id, 'rating' => 5, 'comment' => 'Other review']);
    $url = '/api/v1/products/'.$product->id.'/reviews';
    $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.comment', 'Clear sound')->assertJsonPath('data.0.user.name', 'Rita')
        ->assertJsonMissingPath('data.0.user.email');
    $this->getJson('/api/v1/products/999999/reviews')->assertNotFound();
    $this->postJson($url, ['rating' => 5])->assertUnauthorized();
    Sanctum::actingAs($user);
    $this->postJson($url, ['rating' => 5, 'comment' => 'Updated review'])->assertCreated();
    $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.comment', 'Updated review');
});
