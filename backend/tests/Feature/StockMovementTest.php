<?php

use App\Models\Medication;
use App\Models\MedicationBrand;
use App\Models\MedicationDci;
use App\Models\MedicationForm;
use App\Models\MedicationRoute;
use App\Models\PharmacyStock;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Admin\PharmacyWorkflowService;

test('a pharmacy stock receipt and quantity correction create signed stock movements', function () {
    $user = User::factory()->create();
    $medication = Medication::query()->create([
        'medication_brand_id' => MedicationBrand::query()->create(['name' => 'Marque test'])->id,
        'medication_dci_id' => MedicationDci::query()->create(['name' => 'DCI test'])->id,
        'medication_form_id' => MedicationForm::query()->create(['name' => 'Comprimé'])->id,
        'medication_route_id' => MedicationRoute::query()->create(['name' => 'Orale'])->id,
        'code' => 'MED-TEST',
        'is_active' => true,
    ]);
    $service = app(PharmacyWorkflowService::class);

    $stock = $service->createStock(['medication_id' => $medication->id, 'quantity_on_hand' => 10, 'unit_cost' => 100, 'unit_price' => 150], $user);
    $service->updateStock($stock, ['quantity_on_hand' => 7], $user);

    $movements = StockMovement::query()->where('pharmacy_stock_id', $stock->id)->orderBy('id')->get();
    expect($movements)->toHaveCount(2);
    expect((float) $movements[0]->quantity)->toBe(10.0);
    expect((float) $movements[1]->quantity)->toBe(-3.0);
    expect((float) $movements[1]->quantity_after)->toBe(7.0);
});
