<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CarrierApiController;
use App\Http\Controllers\Api\ExceptionApiController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use Illuminate\Support\Facades\Route;

Route::pattern('shipment', '[0-9]+');
Route::pattern('carrier', '[0-9]+');
Route::pattern('location', '[0-9]+');
Route::pattern('exception', '[0-9]+');

// Public authentication endpoints.
Route::post('/register', [AuthApiController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', [AuthApiController::class, 'user']);

    // Shipments.
    Route::get('/shipments', [ShipmentApiController::class, 'index']);
    Route::post('/shipments', [ShipmentApiController::class, 'store']);
    Route::get('/shipments/{shipment}', [ShipmentApiController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentApiController::class, 'update']);
    Route::delete('/shipments/{shipment}', [ShipmentApiController::class, 'destroy']);

    // Tracking history (append-only).
    Route::get('/shipments/{shipment}/tracking', [ShipmentApiController::class, 'tracking']);
    Route::post('/shipments/{shipment}/tracking', [ShipmentApiController::class, 'storeTracking']);

    // Exceptions.
    Route::get('/shipments/{shipment}/exceptions', [ShipmentApiController::class, 'exceptions']);
    Route::post('/shipments/{shipment}/exceptions', [ShipmentApiController::class, 'storeException']);
    Route::patch('/exceptions/{exception}', [ExceptionApiController::class, 'update']);

    // Reference data.
    Route::get('/carriers', [CarrierApiController::class, 'index']);
    Route::post('/carriers', [CarrierApiController::class, 'store']);
    Route::get('/carriers/{carrier}', [CarrierApiController::class, 'show']);

    Route::get('/locations', [LocationApiController::class, 'index']);
    Route::post('/locations', [LocationApiController::class, 'store']);
    Route::get('/locations/{location}', [LocationApiController::class, 'show']);
});
