<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierApiController;
use App\Http\Controllers\Api\ExceptionApiController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| WorldCargo 360 REST API Routes (Laravel Sanctum)
|--------------------------------------------------------------------------
*/

// Public API Health & Overview Endpoint
Route::get('/', function () {
    return response()->json([
        'success' => true,
        'platform' => 'WorldCargo 360 (CargoTrace) RESTful API',
        'tagline' => 'Track Beyond Borders.',
        'status' => 'online',
        'authentication' => 'Laravel Sanctum Bearer Token',
        'public_endpoints' => [
            'POST /api/register',
            'POST /api/login',
        ],
        'protected_endpoints' => [
            'POST /api/logout',
            'GET /api/user',
            'GET|POST /api/shipments',
            'GET|PUT|PATCH|DELETE /api/shipments/{id}',
            'GET|POST /api/shipments/{id}/tracking',
            'GET|POST /api/shipments/{id}/exceptions',
            'PATCH /api/exceptions/{id}',
            'GET|POST /api/carriers',
            'GET|POST /api/locations',
        ],
    ], 200);
});

// Public Authentication Endpoints
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected API Endpoints (Requires Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Shipments
    Route::get('/shipments', [ShipmentApiController::class, 'index']);
    Route::post('/shipments', [ShipmentApiController::class, 'store']);
    Route::get('/shipments/{id}', [ShipmentApiController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{id}', [ShipmentApiController::class, 'update']);
    Route::delete('/shipments/{id}', [ShipmentApiController::class, 'destroy']);

    // Tracking
    Route::get('/shipments/{id}/tracking', [ShipmentApiController::class, 'tracking']);
    Route::post('/shipments/{id}/tracking', [ShipmentApiController::class, 'addTracking']);

    // Exceptions
    Route::get('/shipments/{id}/exceptions', [ShipmentApiController::class, 'exceptions']);
    Route::post('/shipments/{id}/exceptions', [ShipmentApiController::class, 'addException']);
    Route::patch('/exceptions/{id}', [ExceptionApiController::class, 'update']);

    // Carriers
    Route::get('/carriers', [CarrierApiController::class, 'index']);
    Route::post('/carriers', [CarrierApiController::class, 'store']);

    // Locations
    Route::get('/locations', [LocationApiController::class, 'index']);
    Route::post('/locations', [LocationApiController::class, 'store']);
});
