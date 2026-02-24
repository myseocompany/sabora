<?php

namespace App\Http\Controllers;

use App\Domain\Reservation\ReservationService;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;

class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservationService)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json(
            Reservation::query()->orderBy('reserved_for')->paginate(20)
        );
    }

    public function store(StoreReservationRequest $request): JsonResponse
    {
        $reservation = $this->reservationService->createReservation($request->validated());

        return response()->json($reservation, 201);
    }

    public function convert(Reservation $reservation): JsonResponse
    {
        $this->ensureTenantAccess($reservation);

        $reservation = $this->reservationService->convertReservationToVisit($reservation);

        return response()->json($reservation);
    }
}
