<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case DRAFT = 'draft';
    case UNPAID = 'unpaid';
    case PARTIAL = 'partial';
    case PAID = 'paid';
    case OVERDUE = 'overdue';
    case VOID = 'void';

    public function canAcceptPayment(): bool
    {
        return in_array($this, [self::UNPAID, self::PARTIAL, self::OVERDUE], true);
    }
}