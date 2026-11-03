<?php

namespace App\Enums;

enum SppBillStatus: string
{
    case UNPAID = 'unpaid';
    case PAID = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::UNPAID => 'Belum Lunas',
            self::PAID => 'Lunas',
        };
    }
}
