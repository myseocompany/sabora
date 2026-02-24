<?php

namespace App\Domain\Loyalty;

use App\Models\Customer;
use App\Models\LoyaltyAccount;
use App\Models\Payment;
use App\Models\Visit;

class LoyaltyService
{
    public function recalculateCltv(Customer $customer): Customer
    {
        $computedCltv = (float) Payment::query()
            ->whereHas('order', fn ($query) => $query->where('customer_id', $customer->id))
            ->sum('amount');

        $visitCount = Visit::query()
            ->where('customer_id', $customer->id)
            ->whereNotNull('closed_at')
            ->count();

        $customer->update([
            'cltv' => $computedCltv,
            'total_visits' => $visitCount,
            'last_visit_at' => now(),
        ]);

        LoyaltyAccount::query()->updateOrCreate(
            [
                'tenant_id' => $customer->tenant_id,
                'customer_id' => $customer->id,
            ],
            ['points' => (int) floor($computedCltv / 1000)]
        );

        return $customer->refresh();
    }
}
