<?php

use App\Http\Controllers\Api\V1Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('categories', [V1Controller::class, 'categories'])->middleware('abilities:taxonomy:read');
    Route::get('places', [V1Controller::class, 'places'])->middleware('abilities:taxonomy:read');
    Route::get('posts/{id}', [V1Controller::class, 'show'])->whereNumber('id')->middleware('abilities:posts:read');
    Route::post('posts', [V1Controller::class, 'store'])->middleware('abilities:posts:create-draft');
});
