<?php

namespace App\Enums;

// Colunas da Work Queue
enum TaskColumn: string
{
    case Backlog = 'backlog';
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Done = 'done';
}
