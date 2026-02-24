<?php

namespace App\Domain\Customer;

use App\Models\Customer;

class CustomerService
{
    public function create(array $attributes): Customer
    {
        return Customer::query()->create($attributes);
    }

    public function update(Customer $customer, array $attributes): Customer
    {
        $customer->fill($attributes);
        $customer->save();

        return $customer->refresh();
    }
}
