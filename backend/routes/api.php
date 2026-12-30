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
use App\Http\Controllers\BackInStockController;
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
Route::post('/auth/password/email', [AuthController::class, 'requestPasswordReset'])->middleware('throttle:5,1');
Route::post('/auth/password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');

Route::get('/settings', [PublicController::class, 'settings']);
Route::get('/home', [PublicController::class, 'home']);
Route::get('/governorates', [PublicController::class, 'governorates']);

Route::get('/categories', [MainCategoryController::class, 'index']);
Route::get('/categories/{slug}', [MainCategoryController::class, 'show']);
Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/{slug}', [BrandController::class, 'show']);
Route::get('/product-types', [ProductTypeController::class, 'index']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/compare', [ProductController::class, 'compare']);
Route::post('/products/back-in-stock', [BackInStockController::class, 'store'])->middleware('throttle:10,1');
Route::get('/products/{slug}', [ProductController::class, 'show']);

Route::get('/builds', [BuildController::class, 'index']);
Route::get('/builds/{slug}', [BuildController::class, 'show']);

// Custom builder (public)
Route::get('/build/config', [BuildController::class, 'builderConfig']);
Route::post('/build/preview', [BuildController::class, 'preview']);
Route::post('/build/recommend', [BuildController::class, 'recommend']);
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
Route::post('/cart/coupon', [CartController::class, 'applyCoupon']);
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon']);

// Checkout & guest order access
Route::post('/checkout', [OrderController::class, 'checkout']);
Route::post('/orders/track', [OrderController::class, 'track'])->middleware('throttle:10,1');
Route::get('/orders/guest/{orderNumber}', [OrderController::class, 'guestOrder']);

/*
|--------------------------------------------------------------------------
| Authenticated customer API
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/stop-impersonation', [AuthController::class, 'stopImpersonation']);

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
    Route::get('/back-in-stock', [BackInStockController::class, 'index'])->middleware('permission:settings.manage');
    Route::patch('/back-in-stock/{stockRequest}', [BackInStockController::class, 'update'])->middleware('permission:settings.manage');

    // Products
    Route::middleware('permission:products.view,products.edit')->group(function () {
        Route::get('/products', [AdminProductController::class, 'index'])->middleware('permission:products.view');
        Route::get('/products/{product}', [AdminProductController::class, 'show'])->middleware('permission:products.view');
    });
    Route::middleware('permission:products.edit')->group(function () {
        Route::post('/products', [AdminProductController::class, 'store']);
        Route::post('/products/{product}/images', [AdminProductController::class, 'uploadImages']);
        Route::put('/products/{product}/images/reorder', [AdminProductController::class, 'reorderImages']);
        Route::delete('/products/{product}/images/{image}', [AdminProductController::class, 'deleteImage']);
        Route::put('/products/{product}', [AdminProductController::class, 'update']);
        Route::delete('/products/{product}', [AdminProductController::class, 'destroy']);
    });

    // Categories & product types
    Route::get('/categories', [AdminMainCategoryController::class, 'index'])->middleware('permission:categories.manage,products.view,products.edit');
    Route::middleware('permission:categories.manage')->group(function () {
        Route::post('/categories', [AdminMainCategoryController::class, 'store']);
        Route::post('/categories/{category}/image', [AdminMainCategoryController::class, 'uploadImage']);
        Route::post('/categories/{category}/types', [AdminMainCategoryController::class, 'storeType']);
        Route::put('/categories/{category}', [AdminMainCategoryController::class, 'update']);
        Route::delete('/categories/{category}', [AdminMainCategoryController::class, 'destroy']);
        Route::put('/product-types/{type}', [AdminMainCategoryController::class, 'updateType']);
        Route::delete('/product-types/{type}', [AdminMainCategoryController::class, 'destroyType']);
    });

    // Brands
    Route::get('/brands', [AdminBrandController::class, 'index'])->middleware('permission:brands.manage,products.view,products.edit');
    Route::middleware('permission:brands.manage')->group(function () {
        Route::post('/brands', [AdminBrandController::class, 'store']);
        Route::post('/brands/{brand}/logo', [AdminBrandController::class, 'uploadLogo']);
        Route::put('/brands/{brand}', [AdminBrandController::class, 'update']);
        Route::delete('/brands/{brand}', [AdminBrandController::class, 'destroy']);
    });

    // Attributes
    Route::get('/attributes', [AdminAttributeController::class, 'index'])->middleware('permission:attributes.manage,products.view,products.edit');
    Route::middleware('permission:attributes.manage')->group(function () {
        Route::post('/attributes', [AdminAttributeController::class, 'store']);
        Route::put('/attributes/{attribute}', [AdminAttributeController::class, 'update']);
        Route::delete('/attributes/{attribute}', [AdminAttributeController::class, 'destroy']);
    });

    // Platforms
    Route::get('/platforms', [AdminPlatformController::class, 'index'])->middleware('permission:platforms.manage,products.view,products.edit,builds.manage');
    Route::middleware('permission:platforms.manage')->group(function () {
        Route::post('/platforms', [AdminPlatformController::class, 'store']);
        Route::get('/platforms/{platform}', [AdminPlatformController::class, 'show']);
        Route::put('/platforms/{platform}', [AdminPlatformController::class, 'update']);
        Route::delete('/platforms/{platform}', [AdminPlatformController::class, 'destroy']);
    });

    // Builds (static paths before {build})
    Route::middleware('permission:builds.manage')->group(function () {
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
    });

    // Orders
    Route::get('/orders', [AdminOrderController::class, 'index'])->middleware('permission:orders.view');
    Route::get('/orders/export', [AdminOrderController::class, 'export'])->middleware('permission:orders.view');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->middleware('permission:orders.view');
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->middleware('permission:orders.edit');

    // Shipping rates
    Route::get('/shipping-rates', [AdminShippingRateController::class, 'index'])->middleware('permission:shipping.manage');
    Route::middleware('permission:shipping.manage')->group(function () {
        Route::post('/shipping-rates', [AdminShippingRateController::class, 'store']);
        Route::post('/shipping-rates/bulk', [AdminShippingRateController::class, 'bulkUpdate']);
        Route::put('/shipping-rates/{shippingRate}', [AdminShippingRateController::class, 'update']);
        Route::delete('/shipping-rates/{shippingRate}', [AdminShippingRateController::class, 'destroy']);
    });

    // Settings
    Route::get('/settings', [AdminSettingsController::class, 'index'])->middleware('permission:settings.manage');
    Route::middleware('permission:settings.manage')->group(function () {
        Route::put('/settings', [AdminSettingsController::class, 'update']);
        Route::post('/settings/logo', [AdminSettingsController::class, 'uploadLogo']);
        Route::post('/settings/hero', [AdminSettingsController::class, 'uploadHero']);
    });

    // Users & roles
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::get('/users/{user}', [AdminUserController::class, 'show']);
        Route::put('/users/{user}', [AdminUserController::class, 'update']);
        Route::get('/users/{user}/orders', [AdminUserController::class, 'orders']);
        Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus']);
        Route::post('/users/{user}/password', [AdminUserController::class, 'resetPassword']);
        Route::post('/users/{user}/impersonate', [AdminUserController::class, 'impersonate']);
    });
    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('/roles', [\App\Http\Controllers\Admin\RoleController::class, 'index']);
        Route::post('/roles', [\App\Http\Controllers\Admin\RoleController::class, 'store']);
        Route::get('/roles/{role}', [\App\Http\Controllers\Admin\RoleController::class, 'show']);
        Route::put('/roles/{role}', [\App\Http\Controllers\Admin\RoleController::class, 'update']);
        Route::post('/roles/{role}/duplicate', [\App\Http\Controllers\Admin\RoleController::class, 'duplicate']);
        Route::delete('/roles/{role}', [\App\Http\Controllers\Admin\RoleController::class, 'destroy']);
        Route::get('/permissions', [\App\Http\Controllers\Admin\RoleController::class, 'permissions']);
    });

    // Coupons
    Route::get('/coupons', [\App\Http\Controllers\Admin\CouponController::class, 'index'])->middleware('permission:coupons.manage');
    Route::middleware('permission:coupons.manage')->group(function () {
        Route::post('/coupons', [\App\Http\Controllers\Admin\CouponController::class, 'store']);
        Route::get('/coupons/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'show']);
        Route::put('/coupons/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'update']);
        Route::patch('/coupons/{coupon}/toggle', [\App\Http\Controllers\Admin\CouponController::class, 'toggle']);
        Route::delete('/coupons/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'destroy']);
        Route::get('/coupons/{coupon}/redemptions', [\App\Http\Controllers\Admin\CouponController::class, 'redemptions']);
    });
});
