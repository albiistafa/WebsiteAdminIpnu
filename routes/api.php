<?php

use App\Http\Controllers\Api\PublicPortalController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->group(function () {
    Route::get('/overview', [PublicPortalController::class, 'overview'])
        ->middleware('throttle:60,1')
        ->name('api.public.overview');

    Route::post('/inquiries', [PublicPortalController::class, 'storeInquiry'])
        ->middleware('throttle:10,1')
        ->name('api.public.inquiries.store');
});
