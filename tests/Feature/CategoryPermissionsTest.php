<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('allows only Admin to create categories while sellers can read existing categories', function () {
    $this->postJson('/api/v1/categories', ['name' => 'Audio'])->assertUnauthorized();
    foreach (['Employee', 'Customer', 'Admin'] as $role) {
        $user = User::create(['name' => $role, 'email' => $role.'@category.test', 'password' => 'test-password',
            'role_id' => Role::create(['role_type' => $role])->id]);
        Sanctum::actingAs($user);
        if ($role === 'Admin') {
            $this->postJson('/api/v1/categories', ['name' => 'Audio'])->assertCreated();
        } else {
            $this->postJson('/api/v1/categories', ['name' => 'Audio'])->assertForbidden();
            $this->getJson('/api/v1/categories')->assertOk();
        }
    }
    $this->assertDatabaseCount('categories', 1);
});
