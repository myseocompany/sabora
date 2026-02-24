<?php

namespace App\Http\Controllers;

use App\Domain\Analytics\SegmentService;
use App\Http\Requests\SegmentPreviewRequest;
use Illuminate\Http\JsonResponse;

class SegmentController extends Controller
{
    public function __construct(private readonly SegmentService $segmentService)
    {
    }

    public function preview(SegmentPreviewRequest $request): JsonResponse
    {
        $type = $request->string('type')->toString();

        $customers = match ($type) {
            'frequency' => $this->segmentService->frequency($request->integer('min_visits') ?: 3),
            'cltv' => $this->segmentService->cltv((float) ($request->input('min_cltv') ?? 200000)),
            'favorites' => $this->segmentService->favorites($request->string('keyword')->toString()),
            'zone' => $this->segmentService->zone($request->string('zone')->toString()),
        };

        return response()->json([
            'type' => $type,
            'count' => $customers->count(),
            'customers' => $customers,
        ]);
    }
}
