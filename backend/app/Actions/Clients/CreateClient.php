<?php

namespace App\Actions\Clients;

use App\Models\Client;
use App\Services\Activity\ActivityLogger;
use App\Services\Billing\WorkspacePlan;
use Illuminate\Support\Facades\DB;

class CreateClient
{
    public function __construct(private ActivityLogger $activity, private WorkspacePlan $plan) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Client
    {
        return DB::transaction(function () use ($data) {
            $this->plan->check('clients');
            $client = Client::create($data);
            $this->activity->log('client.created', $client, ['name' => $client->name]);

            return $client;
        });
    }
}
