<?php

namespace App\Services\Tasks;

use App\Enums\TaskColumn;
use App\Models\Task;

/**
 * Ordem dos cartões com espaçamento (docs/00, 2.13): posições de 1000 em 1000;
 * soltar entre dois cartões usa o ponto médio; quando o espaço acaba, a coluna é renumerada.
 */
class TaskPositions
{
    public const GAP = 1000.0;

    // Menor espaço aceito entre dois cartões antes de renumerar
    private const MIN_GAP = 0.0001;

    public function end(TaskColumn $column): float
    {
        $last = Task::query()->where('column', $column)->max('position');

        return $last === null ? self::GAP : (float) $last + self::GAP;
    }

    /**
     * Posição entre os vizinhos informados (nulos = início/fim da coluna).
     */
    public function between(TaskColumn $column, ?Task $after, ?Task $before, Task $moving): float
    {
        $position = $this->compute($after, $before);

        if ($position === null) {
            $this->renumber($column, $moving);
            $after?->refresh();
            $before?->refresh();
            $position = $this->compute($after, $before) ?? $this->end($column);
        }

        return $position;
    }

    private function compute(?Task $after, ?Task $before): ?float
    {
        return match (true) {
            $after !== null && $before !== null => $before->position - $after->position < self::MIN_GAP
                ? null
                : ($after->position + $before->position) / 2,
            $after !== null => $after->position + self::GAP,
            $before !== null => $before->position - self::GAP,
            default => self::GAP,
        };
    }

    private function renumber(TaskColumn $column, Task $moving): void
    {
        $tasks = Task::query()
            ->where('column', $column)
            ->whereKeyNot($moving->getKey())
            ->orderBy('position')
            ->lockForUpdate()
            ->get();

        foreach ($tasks as $i => $task) {
            $task->position = ($i + 1) * self::GAP;
            $task->saveQuietly();
        }
    }
}
