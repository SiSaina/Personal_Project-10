<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RealisticCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function shoppingUser(string $email): User
{
    return User::create(['name' => 'Customer', 'email' => $email, 'password' => 'test-password',
        'role_id' => Role::firstOrCreate(['role_type' => 'Customer'])->id]);
}

it('saves carts and history only for their owner', function () {
    $one = shoppingUser('one@example.test');
    $two = shoppingUser('two@example.test');
    $this->seed(RealisticCatalogueSeeder::class);
    $product = Product::firstOrFail();
    $this->getJson('/api/v1/saved-carts')->assertUnauthorized();
    Sanctum::actingAs($one);
    $this->postJson('/api/v1/saved-carts', ['name' => 'My cart', 'items' => [$product->id => 2]])->assertCreated();
    $this->getJson('/api/v1/saved-carts')->assertOk()->assertJsonPath('data.0.name', 'My cart');
    $this->postJson('/api/v1/products/'.$product->id.'/viewed')->assertNoContent();
    $this->getJson('/api/v1/browsing-history')->assertOk()->assertJsonPath('data.0.id', $product->id);
    $this->postJson('/api/v1/saved-carts', ['name' => 'Bad', 'items' => [$product->id => -1]])->assertUnprocessable();
    Sanctum::actingAs($two);
    $this->getJson('/api/v1/saved-carts')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/browsing-history')->assertOk()->assertJsonCount(0, 'data');
});

it('lists and revokes only the signed in users API tokens without exposing secrets', function () {
    $one = shoppingUser('one@example.test');
    $two = shoppingUser('two@example.test');
    $current = $one->createToken('Current device');
    $other = $one->createToken('Old device');
    $foreign = $two->createToken('Someone else');
    $this->withToken($current->plainTextToken)->getJson('/api/account/sessions')->assertOk()
        ->assertJsonCount(2, 'data')->assertJsonMissingPath('data.0.token');
    $this->deleteJson('/api/account/sessions/'.$foreign->accessToken->id)->assertNotFound();
    $this->deleteJson('/api/account/sessions/'.$other->accessToken->id)->assertNoContent();
    $this->assertDatabaseMissing('personal_access_tokens', ['id' => $other->accessToken->id]);
});

it('replaces random catalogue text without deleting existing product IDs and is repeatable', function () {
    $category = Category::create(['name' => 'Legacy']);
    $product = Product::create(['category_id' => $category->id, 'name' => 'asdfgh', 'description' => 'qwerty',
        'price' => 1, 'offer_price' => 1, 'date' => '2026-01-01', 'stock_quantity' => 7]);
    $this->seed(RealisticCatalogueSeeder::class);
    expect($product->fresh()->name)->toBe('Wireless Over Ear Headphones');
    expect($product->fresh()->stock_quantity)->toBe(7);
    $this->seed(RealisticCatalogueSeeder::class);
    $this->assertDatabaseCount('products', 10);
    $this->assertDatabaseCount('images', 10);
    expect($product->fresh()->images->first()->url)->toBe('/catalogue/bose_headphone_image.png');
});
