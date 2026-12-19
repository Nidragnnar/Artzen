<?php

namespace App\Enums;

// Situação da transação. "paid" = recebido (receita) ou pago (despesa)
enum TransactionStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
}
