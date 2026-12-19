<?php

use App\Enums\CommissionStatus;
use App\Models\Client;
use App\Models\Commission;
use App\Models\Task;

it('calcula os indicadores só com dados do workspace ativo', function () {
    [$ana, $wsAna] = artista('Ana');
    [, $wsBruno] = artista('Bruno');

    Commission::factory()->for($wsAna)->create(['status' => CommissionStatus::Inquiry]);
    Commission::factory()->for($wsAna)->create(['status' => CommissionStatus::InProgress, 'due_date' => '2020-01-01']);
    Commission::factory()->for($wsAna)->create(['status' => CommissionStatus::Delivered]);
    Task::factory()->for($wsAna)->create(['column' => 'todo', 'due_date' => '2020-01-01']);
    // Dados de outro workspace não entram na conta
    Commission::factory()->count(3)->for($wsBruno)->create();
    Client::factory()->count(2)->for($wsBruno)->create();

    $this->actingAs($ana)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('data.active_commissions', 2)
        ->assertJsonPath('data.new_inquiries', 1)
        ->assertJsonPath('data.overdue_commissions', 1)
        ->assertJsonPath('data.overdue_tasks', 1)
        ->assertJsonPath('data.clients_count', 3)
        ->assertJsonPath('data.status_counts.delivered', 1)
        ->assertJsonPath('data.status_counts.review', 0);
});
