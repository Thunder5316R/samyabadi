<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Admin\IntegrationsController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\EpaperController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\AdminAuthenticated;
use Illuminate\Support\Facades\Route;

/* ---------- Admin ---------- */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('throttle:30,1')->group(function () {
        Route::get('login', [AdminLoginController::class, 'show'])->name('login');
        Route::post('login', [AdminLoginController::class, 'login']);
        Route::get('2fa', [AdminLoginController::class, 'challenge'])->name('2fa');
        Route::post('2fa', [AdminLoginController::class, 'verify']);
        Route::get('2fa/setup', [AdminLoginController::class, 'setup'])->name('2fa.setup');
        Route::post('2fa/setup', [AdminLoginController::class, 'confirmSetup']);
    });

    Route::middleware(AdminAuthenticated::class)->group(function () {
        Route::post('logout', [AdminLoginController::class, 'logout'])->name('logout');
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('locale', [AdminController::class, 'setLocale'])->name('locale');

        Route::get('posts', [PostController::class, 'index'])->name('posts.index');
        Route::get('posts/create', [PostController::class, 'create'])->name('posts.create');
        Route::post('posts', [PostController::class, 'store'])->name('posts.store');
        Route::get('posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
        Route::put('posts/{post}', [PostController::class, 'update'])->name('posts.update');
        Route::delete('posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
        Route::post('posts/{post}/submit', [PostController::class, 'submit'])->name('posts.submit');
        Route::post('posts/{post}/publish', [PostController::class, 'publish'])->name('posts.publish');
        Route::post('posts/{post}/schedule', [PostController::class, 'schedule'])->name('posts.schedule');
        Route::post('posts/{post}/return', [PostController::class, 'sendBack'])->name('posts.return');
        Route::post('posts/{post}/revisions/{revision}', [PostController::class, 'restore'])->name('posts.restore');
        Route::get('review', [PostController::class, 'review'])->name('review');
        Route::post('posts/{post}/photocard', [PostController::class, 'photocard'])->name('posts.photocard');
        Route::get('epaper', [EpaperController::class, 'admin'])->name('epaper');
        Route::post('epaper', [EpaperController::class, 'store'])->name('epaper.store');

        Route::get('security', [AdminController::class, 'security'])->name('security');
        Route::post('security/recovery-codes', [AdminController::class, 'regenerateCodes'])->name('security.codes');
        Route::delete('security/devices/{id}', [AdminController::class, 'revokeDevice'])->name('security.device');
        Route::put('security/password', [AdminController::class, 'changePassword'])->name('security.password');

        Route::middleware('can:admin')->group(function () {
            Route::get('categories', [AdminController::class, 'categories'])->name('categories');
            Route::post('categories', [AdminController::class, 'storeCategory'])->name('categories.store');
            Route::post('categories/{category}/move', [AdminController::class, 'moveCategory'])->name('categories.move');
            Route::get('users', [AdminController::class, 'users'])->name('users');
            Route::post('users', [AdminController::class, 'storeUser'])->name('users.store');
            Route::put('users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
            Route::post('users/{user}/reset-2fa', [AdminController::class, 'resetUser2fa'])->name('users.reset2fa');
            Route::get('log', [AdminController::class, 'log'])->name('log');
            Route::get('ads', [IntegrationsController::class, 'ads'])->name('ads');
            Route::post('ads/{slot}', [IntegrationsController::class, 'updateAd'])->name('ads.update');
            Route::get('settings', [IntegrationsController::class, 'settings'])->name('settings');
            Route::put('settings', [IntegrationsController::class, 'updateSettings'])->name('settings.update');
            Route::get('api', [IntegrationsController::class, 'api'])->name('api');
            Route::post('api/tokens', [IntegrationsController::class, 'storeToken'])->name('api.tokens');
            Route::delete('api/tokens/{id}', [IntegrationsController::class, 'revokeToken'])->name('api.tokens.revoke');
            Route::post('api/webhooks', [IntegrationsController::class, 'storeWebhook'])->name('api.webhooks');
            Route::post('api/webhooks/{webhook}/test', [IntegrationsController::class, 'testWebhook'])->name('api.webhooks.test');
            Route::delete('api/webhooks/{webhook}', [IntegrationsController::class, 'deleteWebhook'])->name('api.webhooks.delete');
        });
    });
});

Route::get('cron/{token}', CronController::class)->middleware('throttle:12,1')->name('cron');

/* ---------- Public ---------- */
Route::get('robots.txt', [SeoController::class, 'robots']);
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('news-sitemap.xml', [SeoController::class, 'news'])->name('sitemap.news');
Route::get('epaper', [EpaperController::class, 'show'])->name('epaper');
Route::get('epaper/{date}', [EpaperController::class, 'show'])->where('date', '\d{4}-\d{2}-\d{2}')->name('epaper.date');
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('latest', [SiteController::class, 'latest'])->name('latest');
Route::get('search', [SiteController::class, 'search'])->middleware('throttle:60,1')->name('search');
Route::get('area', [SiteController::class, 'location'])->name('location');
Route::get('{category:slug}', [SiteController::class, 'section'])->where('category', '[a-z0-9-]+')->name('section');
Route::get('{category}/{post}', [SiteController::class, 'article'])->where(['category' => '[a-z0-9-]+', 'post' => '[0-9]+'])->name('article');
