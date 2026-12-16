<?php

namespace App\Http\Requests;

use App\Enums\OrderType;
use App\Support\Tenancy\TenantRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $type = OrderType::tryFrom((string) $this->input('type', OrderType::Table->value));
        $isDelivery = $type === OrderType::Delivery;
        $isTable = $type === null || $type === OrderType::Table;

        return [
            'type' => ['nullable', Rule::enum(OrderType::class)],
            'branch_id' => ['nullable', 'integer', TenantRules::exists('branches')],
            'table_id' => [Rule::requiredIf($isTable), 'nullable', 'integer', TenantRules::exists('tables', true)],
            'customer_id' => ['nullable', 'integer', TenantRules::exists('customers', true)],
            'customer_name' => [Rule::requiredIf(! $isTable), 'nullable', 'string', 'max:120'],
            'customer_phone' => [Rule::requiredIf($isDelivery), 'nullable', 'string', 'max:30'],
            'delivery_address' => [Rule::requiredIf($isDelivery), 'nullable', 'string', 'max:255'],
            'delivery_notes' => ['nullable', 'string', 'max:500'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ];
    }
}
