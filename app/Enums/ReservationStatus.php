<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Scheduled = 'programada';
    case Converted = 'convertida';
    case Cancelled = 'cancelada';
}
