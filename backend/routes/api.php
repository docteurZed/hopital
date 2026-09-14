<?php

use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\PatientDossierController;
use App\Http\Controllers\Admin\PatientJourneyController;
use App\Http\Controllers\Admin\PatientMedicalInfoController;
use App\Http\Controllers\Admin\AdmissionController;
use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\VisitController;
use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\CashSessionController;
use App\Http\Controllers\Admin\CareExecutionController;
use App\Http\Controllers\Admin\CarePlanController;
use App\Http\Controllers\Admin\ClinicalQueueController;
use App\Http\Controllers\Admin\ClinicalFormTemplateController;
use App\Http\Controllers\Admin\ConsumableController;
use App\Http\Controllers\Admin\ConsumableStockController;
use App\Http\Controllers\Admin\MedicationCategoryController;
use App\Http\Controllers\Admin\ConsultationExecutionController;
use App\Http\Controllers\Admin\AccessControlController;
use App\Http\Controllers\Admin\AccountingController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\ImagingExecutionController;
use App\Http\Controllers\Admin\ExamParameterController;
use App\Http\Controllers\Admin\HospitalizationExecutionController;
use App\Http\Controllers\Admin\HospitalBedController;
use App\Http\Controllers\Admin\HospitalRoomController;
use App\Http\Controllers\Admin\InsuranceController;
use App\Http\Controllers\Admin\LaboratoryExecutionController;
use App\Http\Controllers\Admin\PharmacyExecutionController;
use App\Http\Controllers\Admin\PrestationController;
use App\Http\Controllers\Admin\PrestationUnitController;
use App\Http\Controllers\Admin\ConstanteController;
use App\Http\Controllers\Admin\MedicalInfoController;
use App\Http\Controllers\Admin\MedicalDocumentController;
use App\Http\Controllers\Admin\MedicationController;
use App\Http\Controllers\Admin\MedicationDciController;
use App\Http\Controllers\Admin\MedicationFormController;
use App\Http\Controllers\Admin\MedicationRouteController;
use App\Http\Controllers\Admin\PrestationUnitPriceController;
use App\Http\Controllers\Admin\ReportingController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StockMovementController;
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

        Route::get('clinical-form-templates', [ClinicalFormTemplateController::class, 'index']);
        Route::post('clinical-form-templates', [ClinicalFormTemplateController::class, 'store']);
        Route::get('clinical-form-templates/{clinicalFormTemplate}', [ClinicalFormTemplateController::class, 'show']);
        Route::put('clinical-form-templates/{clinicalFormTemplate}', [ClinicalFormTemplateController::class, 'update']);
        Route::post('clinical-form-templates/{clinicalFormTemplate}/publish', [ClinicalFormTemplateController::class, 'publish']);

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
        Route::apiResource('exam-parameters', ExamParameterController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('prestation-units/{prestationUnit}/validity', [PrestationUnitController::class, 'updateValidity']);

        Route::post('prestation-units/{prestationUnit}/prices', [PrestationUnitPriceController::class, 'store']);
        Route::put('prestation-units/{prestationUnit}/prices/{price}', [PrestationUnitPriceController::class, 'update']);
        Route::delete('prestation-units/{prestationUnit}/prices/{price}', [PrestationUnitPriceController::class, 'destroy']);

        Route::apiResource('patients', PatientController::class);

        Route::get('patients/{patient}/dossier/summary', [PatientDossierController::class, 'summary']);
        Route::get('patients/{patient}/dossier/consultations', [PatientDossierController::class, 'consultations']);
        Route::get('patients/{patient}/dossier/prescriptions', [PatientDossierController::class, 'prescriptions']);
        Route::get('patients/{patient}/dossier/laboratory-results', [PatientDossierController::class, 'laboratoryResults']);
        Route::get('patients/{patient}/dossier/imaging-reports', [PatientDossierController::class, 'imagingReports']);
        Route::get('patients/{patient}/episodes', [PatientJourneyController::class, 'episodes']);
        Route::post('patients/{patient}/episodes', [PatientJourneyController::class, 'createEpisode']);
        Route::post('episodes/{episode}/close', [PatientJourneyController::class, 'closeEpisode']);
        Route::get('encounters/{encounter}', [PatientJourneyController::class, 'showEncounter']);
        Route::post('encounters/{encounter}/follow-up', [PatientJourneyController::class, 'createFollowUp']);
        Route::get('patients/{patient}/medical-documents', [MedicalDocumentController::class, 'index']);
        Route::post('patients/{patient}/medical-documents', [MedicalDocumentController::class, 'store']);
        Route::get('medical-documents/{medicalDocument}/download', [MedicalDocumentController::class, 'download']);

        Route::get('patients/{patient}/medical-infos', [PatientMedicalInfoController::class, 'index']);
        Route::put('patients/{patient}/medical-infos/{medicalInfo}', [PatientMedicalInfoController::class, 'upsert']);
        Route::delete('patients/{patient}/medical-infos/{medicalInfo}', [PatientMedicalInfoController::class, 'destroy']);

        Route::get('medication-categories/all', [MedicationCategoryController::class, 'getAll']);
        Route::apiResource('medication-categories', MedicationCategoryController::class);

        Route::get('medication-dcis/all', [MedicationDciController::class, 'getAll']);
        Route::apiResource('medication-dcis', MedicationDciController::class);

        Route::get('medication-forms/all', [MedicationFormController::class, 'getAll']);
        Route::apiResource('medication-forms', MedicationFormController::class);

        Route::get('medication-routes/all', [MedicationRouteController::class, 'getAll']);
        Route::apiResource('medication-routes', MedicationRouteController::class);

        Route::get('medications/active', [MedicationController::class, 'getActiveMedications']);
        Route::put('medications/{medication}/status', [MedicationController::class, 'toggleStatus']);
        Route::apiResource('medications', MedicationController::class);

        Route::post('admission/visits', [AdmissionController::class, 'openVisit']);
        Route::get('admission/context/{patient}', [AdmissionController::class, 'context']);

        Route::post('visits/{visit}/close', [VisitController::class, 'close']);
        Route::post('visits/{visit}/clinical-close', [VisitController::class, 'closeClinical']);
        Route::post('visits/{visit}/financial-close', [VisitController::class, 'closeFinancial']);
        Route::post('visits/{visit}/cancel', [VisitController::class, 'cancel']);
        Route::post('visits', [VisitController::class, 'store']);
        Route::get('visits/context/{patient}', [VisitController::class, 'context']);
        Route::apiResource('visits', VisitController::class)->only(['index', 'show', 'update']);

        Route::get('appointments', [AppointmentController::class, 'index']);
        Route::post('appointments', [AppointmentController::class, 'store']);
        Route::patch('appointments/{appointment}', [AppointmentController::class, 'update']);
        Route::post('appointments/{appointment}/transition', [AppointmentController::class, 'transition']);

        Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show', 'update']);
        Route::get('clinical-queues/{module}', [ClinicalQueueController::class, 'index']);
        Route::get('clinical-queues/{module}/{orderItem}', [ClinicalQueueController::class, 'show']);

        Route::get('billings', [BillingController::class, 'index']);
        Route::get('billings/stats', [BillingController::class, 'stats']);
        Route::post('billings', [BillingController::class, 'store']);
        Route::get('billings/{billing}', [BillingController::class, 'show']);
        Route::post('billings/{billing}/issue', [BillingController::class, 'issue']);
        Route::post('billings/{billing}/cancel', [BillingController::class, 'cancel']);
        Route::post('billings/{billing}/payments', [BillingController::class, 'recordPayment']);
        Route::get('payments', [BillingController::class, 'payments']);

        Route::get('cash-sessions', [CashSessionController::class, 'index']);
        Route::get('cash-sessions/current', [CashSessionController::class, 'current']);
        Route::post('cash-sessions/open', [CashSessionController::class, 'open']);
        Route::get('cash-sessions/{cashSession}', [CashSessionController::class, 'show']);
        Route::post('cash-sessions/{cashSession}/close', [CashSessionController::class, 'close']);
        Route::post('cash-sessions/{cashSession}/remit', [CashSessionController::class, 'remit']);

        Route::get('reporting/overview', [ReportingController::class, 'overview']);
        Route::get('accounting/entries', [AccountingController::class, 'index']);
        Route::get('accounting/balances', [AccountingController::class, 'balances']);
        Route::get('stock-movements', [StockMovementController::class, 'index']);

        Route::post('order-items/{orderItem}/consultation', [ConsultationExecutionController::class, 'upsert']);
        Route::get('consultations/queue', [ConsultationExecutionController::class, 'queue']);
        Route::get('order-items/{orderItem}/consultation', [ConsultationExecutionController::class, 'show']);
        Route::post('order-items/{orderItem}/consultation/start', [ConsultationExecutionController::class, 'start']);
        Route::post('order-items/{orderItem}/consultation/complete', [ConsultationExecutionController::class, 'complete']);

        Route::get('laboratory/specimens', [LaboratoryExecutionController::class, 'specimens']);
        Route::post('laboratory/specimens', [LaboratoryExecutionController::class, 'storeSpecimen']);
        Route::patch('laboratory/specimens/{specimen}/status', [LaboratoryExecutionController::class, 'updateSpecimenStatus']);
        Route::get('laboratory/results', [LaboratoryExecutionController::class, 'results']);
        Route::get('laboratory/pending-results', [LaboratoryExecutionController::class, 'pendingResults']);
        Route::get('laboratory/results/{orderItem}/template', [LaboratoryExecutionController::class, 'resultTemplate']);
        Route::put('laboratory/results/{orderItem}', [LaboratoryExecutionController::class, 'upsertResult']);
        Route::post('laboratory/results/{orderItem}/validate', [LaboratoryExecutionController::class, 'validateResult']);

        Route::get('imaging/reports', [ImagingExecutionController::class, 'index']);
        Route::get('imaging/reports/stats', [ImagingExecutionController::class, 'stats']);
        Route::post('imaging/reports/{orderItem}/start', [ImagingExecutionController::class, 'start']);
        Route::put('hospitalizations/{orderItem}', [HospitalizationExecutionController::class, 'update']);
        Route::post('hospitalizations/{orderItem}/discharge', [HospitalizationExecutionController::class, 'discharge']);
        Route::get('hospital-beds/available', [HospitalBedController::class, 'available']);
        Route::get('hospital-rooms', [HospitalRoomController::class, 'index']);
        Route::post('hospital-rooms', [HospitalRoomController::class, 'store']);
        Route::patch('hospital-rooms/{hospitalRoom}', [HospitalRoomController::class, 'update']);
        Route::post('hospital-rooms/{hospitalRoom}/beds', [HospitalRoomController::class, 'storeBed']);
        Route::patch('hospital-beds/{hospitalBed}', [HospitalRoomController::class, 'updateBed']);
        Route::put('imaging/reports/{orderItem}', [ImagingExecutionController::class, 'upsert']);
        Route::post('imaging/reports/{orderItem}/validate', [ImagingExecutionController::class, 'validateReport']);

        Route::get('care-executions', [CareExecutionController::class, 'index']);
        Route::post('visits/{visit}/care-plans', [CarePlanController::class, 'store']);
        Route::get('care-executions/stats', [CareExecutionController::class, 'stats']);
        Route::post('care-executions/{orderItem}/start', [CareExecutionController::class, 'start']);
        Route::post('care-executions/{orderItem}/complete', [CareExecutionController::class, 'complete']);
        Route::post('care-executions/{orderItem}/cancel', [CareExecutionController::class, 'cancel']);
        Route::put('care-executions/{orderItem}', [CareExecutionController::class, 'upsert']);

        Route::get('pharmacy/prescriptions', [PharmacyExecutionController::class, 'prescriptions']);
        Route::post('pharmacy/prescriptions', [PharmacyExecutionController::class, 'storePrescription']);
        Route::get('pharmacy/dispensations', [PharmacyExecutionController::class, 'dispensations']);
        Route::post('pharmacy/dispensations', [PharmacyExecutionController::class, 'storeDispensation']);
        Route::get('pharmacy/stocks', [PharmacyExecutionController::class, 'stocks']);
        Route::post('pharmacy/stocks', [PharmacyExecutionController::class, 'storeStock']);
        Route::put('pharmacy/stocks/{stock}', [PharmacyExecutionController::class, 'updateStock']);

        Route::get('consumables/stocks', [ConsumableStockController::class, 'index']);
        Route::post('consumables/stocks', [ConsumableStockController::class, 'store']);
        Route::put('consumables/stocks/{consumableStock}', [ConsumableStockController::class, 'update']);
        Route::get('consumables/issuances', [ConsumableStockController::class, 'issuances']);
        Route::post('consumables/issuances', [ConsumableStockController::class, 'issue']);
        Route::put('consumables/{consumable}/status', [ConsumableController::class, 'toggleStatus']);
        Route::apiResource('consumables', ConsumableController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
    });
});
