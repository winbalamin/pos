<?php

namespace App\Enums;

enum TransactionType: string
{
    case In = 'IN';
    case OutPos = 'OUT_POS';
    case Adjustment = 'ADJUSTMENT';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Stock In',
            self::OutPos => 'POS Sale',
            self::Adjustment => 'Adjustment',
        };
    }
}
