<?php

namespace App\Enums;

/** Entrega al cliente (domicilio / para llevar). Las mesas no usan este estado. */
enum DeliveryStatus: string
{
    case Pending = 'pendiente';
    case Dispatched = 'despachado';
    case Delivered = 'entregado';
    case Cancelled = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Dispatched => 'Despachado',
            self::Delivered => 'Entregado',
            self::Cancelled => 'Cancelado',
        };
    }

    public static function open(): array
    {
        return [self::Pending, self::Dispatched];
    }
}
