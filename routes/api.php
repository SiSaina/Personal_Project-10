<?php

use App\Http\Controllers\Api\V1\AddressController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ImageController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PersonalShoppingController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SellerController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\WishlistController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordRecoveryController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/forgot-password', [PasswordRecoveryController::class, 'forgot']);
    Route::post('/reset-password', [PasswordRecoveryController::class, 'reset']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/v1/saved-carts', [PersonalShoppingController::class, 'carts']);
    Route::post('/v1/saved-carts', [PersonalShoppingController::class, 'saveCart']);
    Route::get('/v1/browsing-history', [PersonalShoppingController::class, 'history']);
    Route::post('/v1/products/{product}/viewed', [PersonalShoppingController::class, 'viewed']);
    Route::get('/account/sessions', [PersonalShoppingController::class, 'sessions']);
    Route::delete('/account/sessions/{id}', [PersonalShoppingController::class, 'revokeSession'])->whereNumber('id');
    Route::get('/user', [AuthController::class, 'user'])->name('user');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/v1/wishlist', [WishlistController::class, 'index']);
    Route::post('/v1/wishlist/{product}', [WishlistController::class, 'store']);
    Route::delete('/v1/wishlist/{product}', [WishlistController::class, 'destroy']);
    Route::post('/v1/products/{product}/reviews', [ReviewController::class, 'store']);
    Route::delete('/v1/reviews/{review}', [ReviewController::class, 'destroy']);
});

Route::get('/v1/products/{product}/reviews', [ReviewController::class, 'index']);

Route::prefix('v1/seller')->middleware(['auth:sanctum', 'role:Admin,Employee'])->group(function () {
    Route::get('dashboard', [SellerController::class, 'dashboard']);
    Route::get('categories', [SellerController::class, 'categories']);
    Route::get('products', [SellerController::class, 'products']);
    Route::post('products', [SellerController::class, 'saveProduct']);
    Route::get('products/{product}', [SellerController::class, 'product']);
    Route::put('products/{product}', [SellerController::class, 'saveProduct']);
    Route::get('orders', [SellerController::class, 'orders']);
    Route::get('orders/{order}', [OrderController::class, 'show'])->middleware(\App\Http\Middleware\RequireSellerOrderOwnership::class);
    Route::patch('orders/{order}', [OrderController::class, 'update'])->middleware(\App\Http\Middleware\RequireSellerOrderOwnership::class);
});

Route::prefix('v1')->namespace('App\Http\Controllers\Api\V1')->group(function () {
    Route::post('images/bulk', [ImageController::class, 'bulkStore'])->middleware(['auth:sanctum', 'role:Admin,Employee']);
    Route::post('orders/bulk', [OrderController::class, 'bulkStore']);

    Route::middleware(['auth:sanctum', 'role:Admin,Employee,Customer'])->group(function () {
        Route::apiResource('addresses', AddressController::class);
    });
    Route::apiResource('products', ProductController::class)->only(['index', 'show']);
    Route::middleware(['auth:sanctum', 'role:Admin,Employee'])->group(function () {
        Route::apiResource('products', ProductController::class)->only(['store', 'update']);
        Route::apiResource('images', ImageController::class)->only(['store', 'update']);
    });
    // Read Permissions
    Route::middleware(['auth:sanctum', 'role:Admin,Employee,Customer'])->group(function () {
        Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
        Route::apiResource('images', ImageController::class)->only(['index', 'show']);

        Route::apiResource('orderDetails', OrderDetailController::class)->only(['index', 'show', 'store', 'update']);
        Route::get('orderDetails/userProduct/{id}', [OrderDetailController::class, 'showUserProduct']);

        Route::apiResource('orders', OrderController::class)->only(['index', 'show', 'store', 'update']);
        Route::post('orders/bulk', [OrderController::class, 'bulkStore']);
    });

    // // Create/Update Permissions
    // Route::middleware(['auth:sanctum', 'role:Admin,Employee'])->group(function () {
    //     Route::apiResource('categories', CategoryController::class)->only(['store', 'update']);
    //     Route::apiResource('images', ImageController::class)->only(['store', 'update']);
    //     Route::apiResource('orders', OrderController::class)->only(['store', 'update']);
    //     Route::apiResource('orderDetails', OrderDetailController::class)->only(['store', 'update']);
    //     Route::apiResource('products', ProductController::class)->only(['store', 'update']);
    //     Route::apiResource('users', UserController::class)->only(['store', 'update']);
    //     Route::apiResource('roles', RoleController::class)->only(['store', 'update']);
    // });

    // Full Permissions (admin)
    Route::middleware(['auth:sanctum', 'role:Admin'])->group(function () {
        Route::apiResource('categories', CategoryController::class)->only(['store', 'update']);
        Route::apiResource('users', UserController::class)->only(['index', 'show', 'store', 'update']);
        Route::apiResource('roles', RoleController::class)->only(['index', 'show', 'store', 'update']);
        Route::apiResource('categories', CategoryController::class)->only(['destroy']);
        Route::apiResource('images', ImageController::class)->only(['destroy']);
        Route::apiResource('orders', OrderController::class)->only(['destroy']);
        Route::apiResource('products', ProductController::class)->only(['destroy']);
        Route::apiResource('users', UserController::class)->only(['destroy']);
        Route::apiResource('roles', RoleController::class)->only(['destroy']);
    });
});
