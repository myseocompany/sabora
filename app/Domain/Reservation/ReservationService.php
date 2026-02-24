<?php

namespace App\Domain\Reservation;

use App\Enums\ReservationStatus;
use App\Enums\WaitlistStatus;
use App\Models\Reservation;
use App\Models\WaitlistEntry;

class ReservationService
{
    public function createReservation(array $attributes): Reservation
    {
        $attributes['status'] = $attributes['status'] ?? ReservationStatus::Scheduled;

        return Reservation::query()->create($attributes);
    }

    public function createWaitlistEntry(array $attributes): WaitlistEntry
    {
        $attributes['status'] = $attributes['status'] ?? WaitlistStatus::Waiting;

        return WaitlistEntry::query()->create($attributes);
    }

    public function convertReservationToVisit(Reservation $reservation): Reservation
    {
        $reservation->status = ReservationStatus::Converted;
        $reservation->save();

        return $reservation;
    }
}
