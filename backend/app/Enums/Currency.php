<?php

namespace App\Enums;

// Moedas suportadas desde a modelagem inicial (sem conversão automática)
enum Currency: string
{
    case BRL = 'BRL';
    case USD = 'USD';
}
