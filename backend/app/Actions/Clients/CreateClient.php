<?php

namespace App\Actions\Clients;

use App\Models\Client;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;

class CreateClient
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Client
    {
        return DB::transaction(function () use ($data) {
            $client = Client::create($data);
            $this->activity->log('client.created', $client, ['name' => $client->name]);

            return $client;
        });
    }
}
