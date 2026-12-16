<?php

namespace App\Http\Requests;

use App\Support\Tenancy\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', TenantRules::exists('branches')],
            'customer_id' => ['nullable', 'integer', TenantRules::exists('customers', true)],
            'table_id' => ['nullable', 'integer', TenantRules::exists('tables', true)],
            'party_size' => ['required', 'integer', 'min:1', 'max:20'],
            'reserved_for' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
