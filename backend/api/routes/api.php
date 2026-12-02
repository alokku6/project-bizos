
<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BusinessContextController;
use App\Http\Controllers\Api\V1\BusinessController;
use App\Http\Controllers\Api\StaffController;

use App\Http\Middleware\EnsureBusinessAccess;
use App\Http\Middleware\CheckPermission;

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Authentication
    Route::post('/auth/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1');

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {

        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Business Management
        Route::get('/businesses', [BusinessController::class, 'index']);
        Route::post('/businesses', [BusinessController::class, 'store']);
        Route::get('/businesses/{id}', [BusinessController::class, 'show']);
    });

    // Business Context + Staff Management
    Route::middleware([
        'auth:sanctum',
        EnsureBusinessAccess::class,
    ])->group(function () {

        Route::get('/business/context', [
            BusinessContextController::class,
            'show'
        ]);

        Route::prefix('business/staff')->group(function () {

            Route::get('/', [StaffController::class, 'index'])
                ->middleware(CheckPermission::class . ':staff.view');

            Route::post('/', [StaffController::class, 'store'])
                ->middleware(CheckPermission::class . ':staff.manage');

            Route::put('/{staffId}/role', [StaffController::class, 'updateRole'])
                ->middleware(CheckPermission::class . ':staff.manage');

            Route::patch('/{staffId}/status', [StaffController::class, 'updateStatus'])
                ->middleware(CheckPermission::class . ':staff.manage');
        });
    });
});
