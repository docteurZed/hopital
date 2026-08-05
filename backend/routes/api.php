<?php

use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\AdmissionController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\VisitController;
use App\Http\Controllers\Admin\BillingControllerV2;
use App\Http\Controllers\Admin\CareExecutionController;
use App\Http\Controllers\Admin\ConsultationExecutionController;
use App\Http\Controllers\Admin\AccessControlController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\ImagingExecutionController;
use App\Http\Controllers\Admin\InsuranceController;
use App\Http\Controllers\Admin\LaboratoryExecutionController;
use App\Http\Controllers\Admin\PharmacyExecutionController;
use App\Http\Controllers\Admin\PrestationController;
use App\Http\Controllers\Admin\PrestationUnitController;
use App\Http\Controllers\Admin\ConstanteController;
use App\Http\Controllers\Admin\MedicalInfoController;
use App\Http\Controllers\Admin\PrestationUnitPriceController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\File\FileController;
use App\Http\Resources\Admin\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/user', function (Request $request) {
        return new UserResource($request->user()->loadMissing('units'));
    });

    Route::post('/file-upload', [FileController::class, 'store']);
    Route::get('/patients/search', [PatientController::class, 'search']);

    Route::prefix('admin')->group(function () {
        Route::get('settings', [SettingController::class, 'index']);
        Route::put('settings/{setting}', [SettingController::class, 'update']);

        Route::put('profile/infos', [ProfileController::class, 'updateInfos']);
        Route::put('profile/password', [ProfileController::class, 'updatePassword']);

        Route::get('roles', [AccessControlController::class, 'roles']);
        Route::get('permissions', [AccessControlController::class, 'permissions']);

        Route::put('users/{user}/status', [UserController::class, 'toggleStatus']);
        Route::apiResource('users', UserController::class);

        Route::get('units/active', [UnitController::class, 'getActiveUnits']);
        Route::put('units/{unit}/status', [UnitController::class, 'toggleStatus']);
        Route::apiResource('units', UnitController::class);

        Route::get('constantes/active', [ConstanteController::class, 'getActiveConstantes']);
        Route::put('constantes/{constante}/status', [ConstanteController::class, 'toggleStatus']);
        Route::apiResource('constantes', ConstanteController::class);

        Route::get('medical-infos/active', [MedicalInfoController::class, 'getActiveMedicalInfos']);
        Route::put('medical-infos/{medicalInfo}/status', [MedicalInfoController::class, 'toggleStatus']);
        Route::apiResource('medical-infos', MedicalInfoController::class);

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

        Route::post('admission/visits', [AdmissionController::class, 'openVisit']);
        Route::get('admission/context/{patient}', [AdmissionController::class, 'context']);

        Route::post('visits/{visit}/close', [VisitController::class, 'close']);
        Route::post('visits/{visit}/cancel', [VisitController::class, 'cancel']);
        Route::apiResource('visits', VisitController::class)->only(['index', 'show', 'update']);

        Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show', 'update']);

        Route::get('billings', [BillingControllerV2::class, 'index']);
        Route::post('billings', [BillingControllerV2::class, 'store']);
        Route::get('billings/{billing}', [BillingControllerV2::class, 'show']);
        Route::post('billings/{billing}/issue', [BillingControllerV2::class, 'issue']);
        Route::post('billings/{billing}/payments', [BillingControllerV2::class, 'recordPayment']);
        Route::get('payments', [BillingControllerV2::class, 'payments']);

        Route::post('order-items/{orderItem}/consultation', [ConsultationExecutionController::class, 'upsert']);

        Route::get('laboratory/specimens', [LaboratoryExecutionController::class, 'specimens']);
        Route::post('laboratory/specimens', [LaboratoryExecutionController::class, 'storeSpecimen']);
        Route::get('laboratory/results', [LaboratoryExecutionController::class, 'results']);
        Route::put('laboratory/results/{orderItem}', [LaboratoryExecutionController::class, 'upsertResult']);
        Route::post('laboratory/results/{orderItem}/validate', [LaboratoryExecutionController::class, 'validateResult']);

        Route::get('imaging/reports', [ImagingExecutionController::class, 'index']);
        Route::put('imaging/reports/{orderItem}', [ImagingExecutionController::class, 'upsert']);
        Route::post('imaging/reports/{orderItem}/validate', [ImagingExecutionController::class, 'validateReport']);

        Route::get('care-executions', [CareExecutionController::class, 'index']);
        Route::put('care-executions/{orderItem}', [CareExecutionController::class, 'upsert']);

        Route::get('pharmacy/prescriptions', [PharmacyExecutionController::class, 'prescriptions']);
        Route::post('pharmacy/prescriptions', [PharmacyExecutionController::class, 'storePrescription']);
        Route::get('pharmacy/dispensations', [PharmacyExecutionController::class, 'dispensations']);
        Route::post('pharmacy/prescriptions/{prescription}/dispensations', [PharmacyExecutionController::class, 'storeDispensation']);
        Route::get('pharmacy/stocks', [PharmacyExecutionController::class, 'stocks']);
    });
});
