<?php

namespace App\Http\Requests;

use App\Support\Tenancy\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['nullable', 'integer', TenantRules::exists('branches')],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'favorite_items' => ['nullable', 'string', 'max:255'],
            'allergies' => ['nullable', 'string', 'max:255'],
            'birthday' => ['nullable', 'date'],
            'first_touch' => ['nullable', 'string', 'max:50'],
            'last_touch' => ['nullable', 'string', 'max:50'],
            'zone' => ['nullable', 'string', 'max:100'],
        ];
    }
}
