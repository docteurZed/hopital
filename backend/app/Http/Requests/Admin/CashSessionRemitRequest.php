<?php

namespace App\Http\Requests\Admin;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;

class CashSessionRemitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionEnum::RECEIVE_CASH_REMITTANCES->value);
    }

    public function rules(): array
    {
        return [
            'remittance_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
