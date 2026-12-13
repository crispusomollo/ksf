<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ChurchApiController;
use App\Http\Controllers\Api\V1\PrayerMtnApiController;
use App\Http\Controllers\Api\MpesaWebhookController;
use App\Http\Controllers\Api\V1\MediaApiController;
use App\Http\Controllers\Api\V1\SaccoApiController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/webhooks/mpesa/confirmation', [MpesaWebhookController::class, 'confirmation'])
    ->name('webhooks.mpesa.confirmation');

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/church/overview', [ChurchApiController::class, 'overview']);
        Route::post('/church/givings', [ChurchApiController::class, 'recordGiving']);

        Route::get('/prayer-mountain/overview', [PrayerMtnApiController::class, 'overview']);
        Route::post('/prayer-mountain/bookings', [PrayerMtnApiController::class, 'createBooking']);

        Route::get('/media/overview', [MediaApiController::class, 'overview']);
        Route::post('/media/campaigns', [MediaApiController::class, 'scheduleCampaign']);

        Route::get('/sacco/overview', [SaccoApiController::class, 'overview']);
        Route::get('/sacco/members/{memberNumber}', [SaccoApiController::class, 'memberStatement']);
        Route::post('/sacco/contributions', [SaccoApiController::class, 'recordContribution']);

    });

});