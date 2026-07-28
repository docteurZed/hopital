<?php

use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\AccessControlController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\InsuranceController;
use App\Http\Controllers\Admin\PrestationController;
use App\Http\Controllers\Admin\PrestationUnitController;
use App\Http\Controllers\Admin\PrestationUnitPriceController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\File\FileController;
use App\Http\Resources\Admin\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/user', function (Request $request) {
        return new UserResource($request->user());
    });

    Route::post('/file-upload', [FileController::class, 'store']);

    Route::prefix('admin')->group(function () {
        Route::put('profile/infos', [ProfileController::class, 'updateInfos']);
        Route::put('profile/password', [ProfileController::class, 'updatePassword']);

        Route::get('roles', [AccessControlController::class, 'roles']);
        Route::get('permissions', [AccessControlController::class, 'permissions']);

        Route::put('users/{user}/status', [UserController::class, 'toggleStatus']);
        Route::apiResource('users', UserController::class);

        Route::get('units/active', [UnitController::class, 'getActiveUnits']);
        Route::put('units/{unit}/status', [UnitController::class, 'toggleStatus']);
        Route::apiResource('units', UnitController::class);

        Route::get('prestations/active', [PrestationController::class, 'getActivePrestations']);
        Route::put('prestations/{prestation}/status', [PrestationController::class, 'toggleStatus']);
        Route::apiResource('prestations', PrestationController::class);

        Route::get('insurances/active', [InsuranceController::class, 'getActiveInsurances']);
        Route::put('insurances/{insurance}/status', [InsuranceController::class, 'toggleStatus']);
        Route::apiResource('insurances', InsuranceController::class);

        Route::apiResource('holidays', HolidayController::class);

        Route::apiResource('prestation-units', PrestationUnitController::class);
        Route::patch('prestation-units/{prestationUnit}/validity', [PrestationUnitController::class, 'updateValidity']);

        Route::post('prestation-units/{prestationUnit}/prices', [PrestationUnitPriceController::class, 'store']);
        Route::put('prestation-units/{prestationUnit}/prices/{price}', [PrestationUnitPriceController::class, 'update']);
        Route::delete('prestation-units/{prestationUnit}/prices/{price}', [PrestationUnitPriceController::class, 'destroy']);

        Route::apiResource('patients', PatientController::class);
    });
});
