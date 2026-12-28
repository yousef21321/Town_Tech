<?php

use App\Http\Controllers\Admin\AttributeController as AdminAttributeController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\BuildController as AdminBuildController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MainCategoryController as AdminMainCategoryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PlatformController as AdminPlatformController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\ShippingRateController as AdminShippingRateController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BuildController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\MainCategoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductTypeController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public storefront API
|--------------------------------------------------------------------------
*/
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::get('/settings', [PublicController::class, 'settings']);
Route::get('/home', [PublicController::class, 'home']);
Route::get('/governorates', [PublicController::class, 'governorates']);

Route::get('/categories', [MainCategoryController::class, 'index']);
Route::get('/categories/{slug}', [MainCategoryController::class, 'show']);
Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/{slug}', [BrandController::class, 'show']);
Route::get('/product-types', [ProductTypeController::class, 'index']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);

Route::get('/builds', [BuildController::class, 'index']);
Route::get('/builds/{slug}', [BuildController::class, 'show']);

// Custom builder (public)
Route::get('/build/config', [BuildController::class, 'builderConfig']);
Route::post('/build/preview', [BuildController::class, 'preview']);
Route::post('/build/options/{slot}', [BuildController::class, 'options']);
Route::get('/build/options/{slot}', [BuildController::class, 'options']);
Route::post('/build/cart', [BuildController::class, 'customCart']);
Route::post('/build/quote', [BuildController::class, 'customQuote']);
Route::post('/build/save', [BuildController::class, 'customSave']);

// Cart (guest token or authenticated user)
Route::get('/cart', [CartController::class, 'show']);
Route::post('/cart/items', [CartController::class, 'add']);
Route::patch('/cart/items/{item}', [CartController::class, 'update']);
Route::delete('/cart/items/{item}', [CartController::class, 'remove']);
Route::delete('/cart', [CartController::class, 'clear']);
Route::post('/cart/shipping', [CartController::class, 'shipping']);

// Checkout & guest order access
Route::post('/checkout', [OrderController::class, 'checkout']);
Route::get('/orders/guest/{orderNumber}', [OrderController::class, 'guestOrder']);

/*
|--------------------------------------------------------------------------
| Authenticated customer API
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/account/orders', [OrderController::class, 'myOrders']);
    Route::get('/account/orders/{id}', [OrderController::class, 'myOrder']);
    Route::post('/account/orders/{id}/reorder', [OrderController::class, 'reorder']);
});

/*
|--------------------------------------------------------------------------
| Admin API
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'stats']);

    // Products
    Route::get('/products', [AdminProductController::class, 'index']);
    Route::post('/products', [AdminProductController::class, 'store']);
    Route::post('/products/{product}/images', [AdminProductController::class, 'uploadImages']);
    Route::put('/products/{product}/images/reorder', [AdminProductController::class, 'reorderImages']);
    Route::delete('/products/{product}/images/{image}', [AdminProductController::class, 'deleteImage']);
    Route::get('/products/{product}', [AdminProductController::class, 'show']);
    Route::put('/products/{product}', [AdminProductController::class, 'update']);
    Route::delete('/products/{product}', [AdminProductController::class, 'destroy']);

    // Categories & product types
    Route::get('/categories', [AdminMainCategoryController::class, 'index']);
    Route::post('/categories', [AdminMainCategoryController::class, 'store']);
    Route::post('/categories/{category}/image', [AdminMainCategoryController::class, 'uploadImage']);
    Route::post('/categories/{category}/types', [AdminMainCategoryController::class, 'storeType']);
    Route::put('/categories/{category}', [AdminMainCategoryController::class, 'update']);
    Route::delete('/categories/{category}', [AdminMainCategoryController::class, 'destroy']);
    Route::put('/product-types/{type}', [AdminMainCategoryController::class, 'updateType']);
    Route::delete('/product-types/{type}', [AdminMainCategoryController::class, 'destroyType']);

    // Brands
    Route::get('/brands', [AdminBrandController::class, 'index']);
    Route::post('/brands', [AdminBrandController::class, 'store']);
    Route::post('/brands/{brand}/logo', [AdminBrandController::class, 'uploadLogo']);
    Route::put('/brands/{brand}', [AdminBrandController::class, 'update']);
    Route::delete('/brands/{brand}', [AdminBrandController::class, 'destroy']);

    // Attributes
    Route::get('/attributes', [AdminAttributeController::class, 'index']);
    Route::post('/attributes', [AdminAttributeController::class, 'store']);
    Route::put('/attributes/{attribute}', [AdminAttributeController::class, 'update']);
    Route::delete('/attributes/{attribute}', [AdminAttributeController::class, 'destroy']);

    // Platforms
    Route::get('/platforms', [AdminPlatformController::class, 'index']);
    Route::post('/platforms', [AdminPlatformController::class, 'store']);
    Route::get('/platforms/{platform}', [AdminPlatformController::class, 'show']);
    Route::put('/platforms/{platform}', [AdminPlatformController::class, 'update']);
    Route::delete('/platforms/{platform}', [AdminPlatformController::class, 'destroy']);

    // Builds (static paths before {build})
    Route::get('/builds', [AdminBuildController::class, 'index']);
    Route::post('/builds', [AdminBuildController::class, 'store']);
    Route::get('/builds/requests', [AdminBuildController::class, 'requests']);
    Route::get('/builds/picker/{slot}', [AdminBuildController::class, 'picker']);
    Route::get('/builds/{build}', [AdminBuildController::class, 'show']);
    Route::put('/builds/{build}', [AdminBuildController::class, 'update']);
    Route::delete('/builds/{build}', [AdminBuildController::class, 'destroy']);
    Route::post('/builds/{build}/duplicate', [AdminBuildController::class, 'duplicate']);
    Route::post('/builds/{build}/featured', [AdminBuildController::class, 'toggleFeatured']);
    Route::post('/builds/{build}/image', [AdminBuildController::class, 'uploadImage']);
    Route::post('/builds/{build}/items', [AdminBuildController::class, 'addItem']);
    Route::patch('/builds/{build}/items/{item}', [AdminBuildController::class, 'updateItem']);
    Route::delete('/builds/{build}/items/{item}', [AdminBuildController::class, 'removeItem']);
    Route::post('/builds/{build}/publish', [AdminBuildController::class, 'publish']);
    Route::post('/builds/{build}/unpublish', [AdminBuildController::class, 'unpublish']);
    Route::post('/builds/{build}/request-status', [AdminBuildController::class, 'updateRequestStatus']);
    Route::post('/builds/{build}/convert-order', [AdminBuildController::class, 'convertOrder']);
    Route::post('/builds/{build}/convert-build', [AdminBuildController::class, 'convertToPublished']);

    // Orders
    Route::get('/orders', [AdminOrderController::class, 'index']);
    Route::get('/orders/export', [AdminOrderController::class, 'export']);
    Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus']);

    // Shipping rates
    Route::get('/shipping-rates', [AdminShippingRateController::class, 'index']);
    Route::post('/shipping-rates', [AdminShippingRateController::class, 'store']);
    Route::post('/shipping-rates/bulk', [AdminShippingRateController::class, 'bulkUpdate']);
    Route::put('/shipping-rates/{shippingRate}', [AdminShippingRateController::class, 'update']);
    Route::delete('/shipping-rates/{shippingRate}', [AdminShippingRateController::class, 'destroy']);

    // Settings
    Route::get('/settings', [AdminSettingsController::class, 'index']);
    Route::put('/settings', [AdminSettingsController::class, 'update']);
    Route::post('/settings/logo', [AdminSettingsController::class, 'uploadLogo']);
    Route::post('/settings/hero', [AdminSettingsController::class, 'uploadHero']);

    // Users
    Route::get('/users', [AdminUserController::class, 'index']);
    Route::get('/users/{user}/orders', [AdminUserController::class, 'orders']);
    Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus']);
});
