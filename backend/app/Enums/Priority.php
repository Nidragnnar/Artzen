<?php

namespace App\Enums;

// Prioridade de comissões e tarefas
enum Priority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
    case Urgent = 'urgent';
}
