<?php

namespace App\Services\Admin;

use App\Models\MedicalInfo;
use App\Models\Patient;
use App\Models\PatientMedicalInformationValue;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class PatientMedicalInfoService
{
    public function list(Patient $patient): Collection
    {
        return PatientMedicalInformationValue::query()
            ->where('patient_id', $patient->id)
            ->with(['definition', 'recorder'])
            ->get();
    }

    public function record(Patient $patient, MedicalInfo $medicalInfo, array $data, User $user): PatientMedicalInformationValue
    {
        $this->assertValidValue($medicalInfo, $data['value'] ?? null);

        return PatientMedicalInformationValue::query()->updateOrCreate(
            [
                'patient_id' => $patient->id,
                'medical_information_definition_id' => $medicalInfo->id,
            ],
            [
                'value' => $data['value'] ?? null,
                'comment' => $data['comment'] ?? null,
                'recorded_at' => now(),
                'recorded_by' => $user->id,
            ]
        );
    }

    public function delete(Patient $patient, MedicalInfo $medicalInfo): void
    {
        PatientMedicalInformationValue::query()
            ->where('patient_id', $patient->id)
            ->where('medical_information_definition_id', $medicalInfo->id)
            ->delete();
    }

    private function assertValidValue(MedicalInfo $medicalInfo, mixed $value): void
    {
        if ($value === null) {
            return;
        }

        if ($medicalInfo->type === 'boolean' && !is_bool($value)) {
            throw ValidationException::withMessages(['value' => ['Cette information attend une valeur booleenne.']]);
        }

        if (in_array($medicalInfo->type, ['select', 'multi_select'], true)) {
            $options = $medicalInfo->options ?? [];
            $values = $medicalInfo->type === 'multi_select' ? (array) $value : [$value];

            foreach ($values as $item) {
                if (!in_array($item, $options, true)) {
                    throw ValidationException::withMessages(['value' => ['Valeur invalide pour cette liste d\'options.']]);
                }
            }
        }
    }
}
