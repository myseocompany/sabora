<?php

namespace App\Enums;

enum KitchenStatus: string
{
    case Pending = 'pendiente';
    case Preparing = 'en_preparacion';
    case Ready = 'listo';
    case Delivered = 'entregado';
    case Cancelled = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Preparing => 'En preparación',
            self::Ready => 'Listo',
            self::Delivered => 'Entregado',
            self::Cancelled => 'Cancelado',
        };
    }

    /** Estados que siguen visibles en cocina. */
    public static function open(): array
    {
        return [self::Pending, self::Preparing, self::Ready];
    }

    /** @return array<int, self> */
    public function next(): array
    {
        return match ($this) {
            self::Pending => [self::Preparing, self::Cancelled],
            self::Preparing => [self::Ready, self::Cancelled],
            self::Ready => [self::Delivered, self::Cancelled],
            default => [],
        };
    }

    public function canMoveTo(self $to): bool
    {
        return in_array($to, $this->next(), true);
    }
}
