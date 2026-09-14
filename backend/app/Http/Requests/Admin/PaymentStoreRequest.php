<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentMethodEnum;
use App\Enums\PaymentPayerTypeEnum;
use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::RECORD_PAYMENTS->value);
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payer_type' => ['nullable', Rule::in(PaymentPayerTypeEnum::values())],
            'insurance_id' => ['nullable', 'integer', 'exists:insurances,id', 'required_if:payer_type,insurance'],
            'payment_method' => ['nullable', 'string', Rule::in(PaymentMethodEnum::values())],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
