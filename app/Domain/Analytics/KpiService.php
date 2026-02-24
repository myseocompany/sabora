<?php

namespace App\Domain\Analytics;

use App\Domain\Analytics\Queries\KpiQuery;
use Carbon\Carbon;

class KpiService
{
    public function __construct(private readonly KpiQuery $kpiQuery)
    {
    }

    public function dashboard(?string $from = null, ?string $to = null, ?int $branchId = null): array
    {
        $start = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $end = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        return [
            'period' => [
                'from' => $start->toDateTimeString(),
                'to' => $end->toDateTimeString(),
            ],
            'retention_rate' => $this->kpiQuery->retentionRate($start, $end, $branchId),
            'average_spend' => $this->kpiQuery->averageSpend($start, $end, $branchId),
            'average_table_time_minutes' => $this->kpiQuery->averageTableTimeMinutes($start, $end, $branchId),
            'first_response_time_minutes' => $this->kpiQuery->firstResponseTimeMinutes($start, $end, $branchId),
        ];
    }
}
