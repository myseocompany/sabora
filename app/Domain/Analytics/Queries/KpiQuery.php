<?php

namespace App\Domain\Analytics\Queries;

use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class KpiQuery
{
    public function retentionRate(Carbon $from, Carbon $to, ?int $branchId = null): float
    {
        $base = Customer::query();

        if ($branchId) {
            $base->where('branch_id', $branchId);
        }

        $activeCustomers = (clone $base)
            ->where('last_visit_at', '>=', $from)
            ->count();

        if ($activeCustomers === 0) {
            return 0.0;
        }

        $retainedCustomers = (clone $base)
            ->where('last_visit_at', '>=', $from)
            ->where('total_visits', '>=', 2)
            ->count();

        return round(($retainedCustomers / $activeCustomers) * 100, 2);
    }

    public function averageSpend(Carbon $from, Carbon $to, ?int $branchId = null): float
    {
        $query = Payment::query()
            ->whereBetween('paid_at', [$from, $to]);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return round((float) ($query->average('amount') ?? 0), 2);
    }

    public function averageTableTimeMinutes(Carbon $from, Carbon $to, ?int $branchId = null): float
    {
        $query = Visit::query()
            ->whereNotNull('closed_at')
            ->whereBetween('opened_at', [$from, $to]);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $raw = DB::getDriverName() === 'sqlite'
            ? 'AVG(strftime("%s", closed_at) - strftime("%s", opened_at)) as avg_seconds'
            : 'AVG(TIMESTAMPDIFF(SECOND, opened_at, closed_at)) as avg_seconds';

        $avgSeconds = $query->selectRaw($raw)->value('avg_seconds');

        return round(((float) $avgSeconds) / 60, 2);
    }

    public function firstResponseTimeMinutes(Carbon $from, Carbon $to, ?int $branchId = null): float
    {
        $query = Conversation::query()
            ->whereNotNull('first_incoming_at')
            ->whereNotNull('first_outgoing_at')
            ->whereBetween('created_at', [$from, $to]);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $raw = DB::getDriverName() === 'sqlite'
            ? 'AVG(strftime("%s", first_outgoing_at) - strftime("%s", first_incoming_at)) as avg_seconds'
            : 'AVG(TIMESTAMPDIFF(SECOND, first_incoming_at, first_outgoing_at)) as avg_seconds';

        $avgSeconds = $query->selectRaw($raw)->value('avg_seconds');

        return round(((float) $avgSeconds) / 60, 2);
    }
}
