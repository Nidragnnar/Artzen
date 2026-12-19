<?php

namespace App\Enums;

// Receita ou despesa
enum TransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';
}
