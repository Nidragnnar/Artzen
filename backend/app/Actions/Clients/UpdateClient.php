<?php

namespace App\Actions\Clients;

use App\Models\Client;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;

class UpdateClient
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Client $client, array $data): Client
    {
        return DB::transaction(function () use ($client, $data) {
            $client->update($data);
            if ($client->wasChanged()) {
                $this->activity->log('client.updated', $client, ['changes' => $this->activity->changes($client)]);
            }

            return $client;
        });
    }
}
