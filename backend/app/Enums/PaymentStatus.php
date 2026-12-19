<?php

namespace App\Enums;

// Situação de pagamento da comissão, sempre calculada das receitas (nunca gravada)
enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';

    public static function for(int $price, int $paid): ?self
    {
        if ($price <= 0) {
            return null;
        }

        return match (true) {
            $paid <= 0 => self::Unpaid,
            $paid < $price => self::Partial,
            default => self::Paid,
        };
    }
}
