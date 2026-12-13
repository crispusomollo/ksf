<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\MpesaWebhookController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/webhooks/mpesa/confirmation', [MpesaWebhookController::class, 'confirmation'])
    ->name('webhooks.mpesa.confirmation');