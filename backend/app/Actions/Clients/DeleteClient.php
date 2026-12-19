<?php

namespace App\Actions\Clients;

use App\Models\Client;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Exclusão lógica (soft delete). Comissões antigas continuam mostrando o cliente.
 * Cliente com comissão em andamento não pode ser excluído.
 */
class DeleteClient
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(Client $client): void
    {
        if ($client->activeCommissions()->exists()) {
            throw ValidationException::withMessages([
                'client' => __('Este cliente tem comissões em andamento. Conclua ou cancele antes de excluir.'),
            ]);
        }

        DB::transaction(function () use ($client) {
            $client->delete();
            $this->activity->log('client.deleted', $client, ['name' => $client->name]);
        });
    }
}
