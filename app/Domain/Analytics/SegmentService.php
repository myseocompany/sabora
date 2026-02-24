<?php

namespace App\Domain\Analytics;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Collection;

class SegmentService
{
    public function frequency(int $minVisits = 3): Collection
    {
        return Customer::query()
            ->where('total_visits', '>=', $minVisits)
            ->orderByDesc('total_visits')
            ->get();
    }

    public function cltv(float $minCltv = 200000): Collection
    {
        return Customer::query()
            ->where('cltv', '>=', $minCltv)
            ->orderByDesc('cltv')
            ->get();
    }

    public function favorites(string $keyword): Collection
    {
        return Customer::query()
            ->where('favorite_items', 'like', '%'.$keyword.'%')
            ->orderBy('name')
            ->get();
    }

    public function zone(string $zone): Collection
    {
        return Customer::query()
            ->where('zone', $zone)
            ->orderBy('name')
            ->get();
    }
}
