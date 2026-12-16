<?php

namespace App\Http\Requests;

use App\Enums\TableStatus;
use App\Support\Tenancy\TenantRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', TenantRules::exists('branches')],
            'name' => ['required', 'string', 'max:60'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'status' => ['nullable', Rule::enum(TableStatus::class)],
        ];
    }
}
