<?php

namespace App\Enums;

enum OrderStatus: string
{
    case New = 'nuevo';
    case InPreparation = 'en_preparacion';
    case Served = 'servido';
    case Closed = 'cerrado';
}
