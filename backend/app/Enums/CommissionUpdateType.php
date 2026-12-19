<?php

namespace App\Enums;

// Tipo de atualização registrada numa comissão
enum CommissionUpdateType: string
{
    case Note = 'note';
    case Progress = 'progress';
    case StatusChange = 'status_change';
}
