<?php

namespace App\Http\Controllers;

use App\Domain\Analytics\KpiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly KpiService $kpiService)
    {
    }

    public function kpis(Request $request): JsonResponse
    {
        $payload = $this->kpiService->dashboard(
            from: $request->string('from')->toString() ?: null,
            to: $request->string('to')->toString() ?: null,
            branchId: $request->integer('branch_id') ?: null,
        );

        return response()->json($payload);
    }
}
