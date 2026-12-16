<?php

namespace App\Http\Requests;

use App\Support\Tenancy\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreConsentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', TenantRules::exists('customers', true)],
            'channel' => ['required', 'string', 'max:50'],
            'purpose' => ['required', 'string', 'max:120'],
        ];
    }
}
