<?php

namespace App\Enums;

enum OrderType: string
{
    case Table = 'mesa';
    case Delivery = 'domicilio';
    case Takeaway = 'llevar';

    public function label(): string
    {
        return match ($this) {
            self::Table => 'Mesa',
            self::Delivery => 'Domicilio',
            self::Takeaway => 'Para llevar',
        };
    }

    public function requiresTable(): bool
    {
        return $this === self::Table;
    }
}
