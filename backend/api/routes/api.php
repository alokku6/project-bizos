
<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BusinessContextController;
use App\Http\Controllers\Api\V1\BusinessController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\UnitController;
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


        // Category Management
        Route::prefix('business/categories')->group(function () {

            Route::get('/', [CategoryController::class, 'index'])
                ->middleware(CheckPermission::class . ':products.view');

            Route::post('/', [CategoryController::class, 'store'])
                ->middleware(CheckPermission::class . ':products.create');

            Route::get('/{categoryId}', [CategoryController::class, 'show'])
                ->middleware(CheckPermission::class . ':products.view');

            Route::put('/{categoryId}', [CategoryController::class, 'update'])
                ->middleware(CheckPermission::class . ':products.edit');

            Route::delete('/{categoryId}', [CategoryController::class, 'destroy'])
                ->middleware(CheckPermission::class . ':products.delete');
        });

        // Unit Management
        Route::prefix('business/units')->group(function () {

            Route::get('/', [UnitController::class, 'index'])
                ->middleware(CheckPermission::class . ':products.view');

            Route::post('/', [UnitController::class, 'store'])
                ->middleware(CheckPermission::class . ':products.create');

            Route::get('/{unitId}', [UnitController::class, 'show'])
                ->middleware(CheckPermission::class . ':products.view');

            Route::put('/{unitId}', [UnitController::class, 'update'])
                ->middleware(CheckPermission::class . ':products.edit');

            Route::delete('/{unitId}', [UnitController::class, 'destroy'])
                ->middleware(CheckPermission::class . ':products.delete');
        });



        // Product Management
        Route::prefix('business/products')->group(function () {

            Route::get('/', [ProductController::class, 'index'])
                ->middleware(CheckPermission::class . ':products.view');

            Route::post('/', [ProductController::class, 'store'])
                ->middleware(CheckPermission::class . ':products.create');

            Route::get('/{productId}', [ProductController::class, 'show'])
                ->middleware(CheckPermission::class . ':products.view');

            Route::put('/{productId}', [ProductController::class, 'update'])
                ->middleware(CheckPermission::class . ':products.edit');

            Route::delete('/{productId}', [ProductController::class, 'destroy'])
                ->middleware(CheckPermission::class . ':products.delete');
        });
    });
});
