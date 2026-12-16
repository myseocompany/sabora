<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pendiente';
    case Paid = 'pagado';
    case Voided = 'anulado';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Por cobrar',
            self::Paid => 'Pagado',
            self::Voided => 'Anulado',
        };
    }
}
