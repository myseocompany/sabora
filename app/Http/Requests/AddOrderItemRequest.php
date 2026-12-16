<?php

namespace App\Http\Requests;

use App\Support\Tenancy\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class AddOrderItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', TenantRules::exists('products', true)],
            'qty' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }
}
