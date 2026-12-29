<?php

use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

// Server-side crawler / Open Graph entry points. Non-crawlers receive the SPA shell.
Route::get('/products/{slug}', [SeoController::class, 'product']);
Route::get('/product/{slug}', [SeoController::class, 'product']);
Route::get('/builds/{slug}', [SeoController::class, 'build']);
Route::get('/categories/{slug}', [SeoController::class, 'category']);
Route::get('/category/{slug}', [SeoController::class, 'category']);

// A crawler-safe fallback for any other page: SPA shell for browsers, default OG tags for bots.
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('/robots.txt', [SeoController::class, 'robots']);

Route::fallback(function (\Illuminate\Http\Request $request) {
    if ($request->is('/')) {
        return app(SeoController::class)->home($request);
    }
    $candidates = array_filter([
        config('app.spa_index_path'),
        base_path('../frontend/dist/index.html'),
        public_path('spa/index.html'),
    ]);
    foreach ($candidates as $path) {
        if ($path && is_file($path)) {
            return response()->file($path, ['Content-Type' => 'text/html; charset=UTF-8']);
        }
    }
    $frontend = rtrim((string) config('app.frontend_url', ''), '/');
    if ($frontend && $frontend !== rtrim((string) config('app.url', ''), '/')) {
        return redirect()->away($frontend.'/'.ltrim($request->path(), '/'));
    }
    return response('<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>Town Tech</title></head><body><h1>Town Tech</h1></body></html>', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
});
