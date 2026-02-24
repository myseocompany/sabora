<?php

namespace App\Http\Controllers;

use App\Domain\Reservation\ReservationService;
use App\Http\Requests\StoreWaitlistEntryRequest;
use App\Models\WaitlistEntry;
use Illuminate\Http\JsonResponse;

class WaitlistController extends Controller
{
    public function __construct(private readonly ReservationService $reservationService)
    {
    }

    public function index(): JsonResponse
    {
        $entries = WaitlistEntry::query()->orderBy('created_at')->paginate(20);

        return response()->json($entries);
    }

    public function store(StoreWaitlistEntryRequest $request): JsonResponse
    {
        $entry = $this->reservationService->createWaitlistEntry($request->validated());

        return response()->json($entry, 201);
    }
}
