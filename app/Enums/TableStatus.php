<?php

namespace App\Enums;

enum TableStatus: string
{
    case Free = 'libre';
    case Reserved = 'reservada';
    case Occupied = 'ocupada';
    case Cleaning = 'limpieza';
}
