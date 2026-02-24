<?php

namespace App\Http\Requests;

class UpdateCustomerRequest extends StoreCustomerRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['name'][0] = 'sometimes';
        $rules['phone'][0] = 'sometimes';

        return $rules;
    }
}
