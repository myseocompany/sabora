<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'table_id' => ['required', 'integer', 'exists:tables,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
        ];
    }
}
