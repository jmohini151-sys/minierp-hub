<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case SHOPIFY_GATEWAY = 'shopify_gateway';
    case BANK_TRANSFER = 'bank_transfer';
    case UPI = 'upi';
    case CHEQUE = 'cheque';
    case CASH = 'cash';
    case CREDIT_NOTE = 'credit_note';
}