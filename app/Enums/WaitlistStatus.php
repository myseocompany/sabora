<?php

namespace App\Enums;

enum WaitlistStatus: string
{
    case Waiting = 'espera';
    case Seated = 'sentado';
    case Cancelled = 'cancelada';
}
