<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChargeOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'method' => ['required', 'in:efectivo,nequi'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
        ];
    }
}
