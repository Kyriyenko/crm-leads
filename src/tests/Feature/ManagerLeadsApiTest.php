<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Manager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerLeadsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_manager_leads_with_call_aggregates(): void
    {
        $manager = Manager::create(['name' => 'John']);
        $otherManager = Manager::create(['name' => 'Bob']);

        $lead = Lead::create(['name' => 'Alice', 'phone' => '111']);
        $this->postJson("/api/leads/{$lead->id}/calls", ['duration' => 20, 'result' => 'no_answer', 'manager_id' => $manager->id]);
        $this->postJson("/api/leads/{$lead->id}/calls", ['duration' => 40, 'result' => 'callback_later', 'manager_id' => $manager->id]);

        $otherLead = Lead::create(['name' => 'Carl', 'phone' => '222']);
        $this->postJson("/api/leads/{$otherLead->id}/calls", ['duration' => 15, 'result' => 'no_answer', 'manager_id' => $otherManager->id]);

        $response = $this->getJson("/api/managers/{$manager->id}/leads");

        $response->assertOk()->assertExactJson([
            'data' => [
                [
                    'id' => $lead->id,
                    'name' => 'Alice',
                    'status' => 'in_progress',
                    'calls_count' => 2,
                    'total_call_duration' => 60,
                ],
            ],
        ]);
    }

    public function test_it_returns_empty_list_for_manager_without_leads(): void
    {
        $manager = Manager::create(['name' => 'John']);

        $response = $this->getJson("/api/managers/{$manager->id}/leads");

        $response->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_it_returns_404_for_missing_manager(): void
    {
        $response = $this->getJson('/api/managers/999/leads');

        $response->assertNotFound();
    }
}
