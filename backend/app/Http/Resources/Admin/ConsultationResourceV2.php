<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsultationResourceV2 extends JsonResource
{
    public function __construct($resource, private readonly array $abnormalFlags = [])
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_item_id' => $this->order_item_id,
            'doctor_id' => $this->doctor_id,
            'chief_complaint' => $this->chief_complaint,
            'history' => $this->history,
            'physical_exam' => $this->physical_exam,
            'diagnostic' => $this->diagnosis,
            'treatment_plan' => $this->treatment_plan,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'doctor' => new UserResource($this->whenLoaded('doctor')),
            'order_item' => new OrderItemResource($this->whenLoaded('orderItem')),
            'constantes' => $this->whenLoaded('constantes', function () {
                return $this->constantes->map(function ($item) {
                    $flag = $this->abnormalFlags[$item->id] ?? null;

                    return [
                        'id' => $item->id,
                        'constante_id' => $item->constante_id,
                        'value' => $item->value,
                        'unit' => $item->constante?->unit,
                        'comment' => $item->comment,
                        'abnormal' => $flag['abnormal'] ?? null,
                        'reference_min' => $flag['reference_min'] ?? null,
                        'reference_max' => $flag['reference_max'] ?? null,
                        'constante' => $item->relationLoaded('constante') ? [
                            'id' => $item->constante?->id,
                            'name' => $item->constante?->name,
                        ] : null,
                    ];
                });
            }),
            'medical_infos' => $this->whenLoaded('medicalInfos', function () {
                return $this->medicalInfos->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'medical_info_id' => $item->medical_info_id,
                        'value' => $item->value,
                        'comment' => $item->comment,
                        'medical_info' => $item->relationLoaded('medicalInfo') ? [
                            'id' => $item->medicalInfo?->id,
                            'label' => $item->medicalInfo?->label,
                        ] : null,
                    ];
                });
            }),
        ];
    }
}
