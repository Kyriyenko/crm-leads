<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Manager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CallApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_call_moves_lead_to_in_progress_and_assigns_manager(): void
    {
        $manager = Manager::create(['name' => 'John']);
        $lead = Lead::create(['name' => 'Alice', 'phone' => '111']);

        $response = $this->postJson("/api/leads/{$lead->id}/calls", [
            'duration' => 30,
            'result' => 'callback_later',
            'manager_id' => $manager->id,
        ]);

        $response->assertCreated()->assertJsonPath('data.lead_status', 'in_progress');

        $lead->refresh();
        $this->assertEquals('in_progress', $lead->status->value);
        $this->assertEquals($manager->id, $lead->manager_id);
    }

    public function test_existing_manager_is_not_overwritten(): void
    {
        $firstManager = Manager::create(['name' => 'John']);
        $secondManager = Manager::create(['name' => 'Bob']);
        $lead = Lead::create(['name' => 'Alice', 'phone' => '111']);
        $lead->manager_id = $firstManager->id;
        $lead->save();

        $this->postJson("/api/leads/{$lead->id}/calls", [
            'duration' => 10,
            'result' => 'callback_later',
            'manager_id' => $secondManager->id,
        ]);

        $lead->refresh();
        $this->assertEquals($firstManager->id, $lead->manager_id);
    }

    public function test_successful_call_marks_lead_as_won(): void
    {
        $manager = Manager::create(['name' => 'John']);
        $lead = Lead::create(['name' => 'Alice', 'phone' => '111']);

        $response = $this->postJson("/api/leads/{$lead->id}/calls", [
            'duration' => 60,
            'result' => 'success',
            'manager_id' => $manager->id,
        ]);

        $response->assertCreated()->assertJsonPath('data.lead_status', 'won');

        $lead->refresh();
        $this->assertEquals('won', $lead->status->value);
    }

    public function test_three_consecutive_no_answer_calls_mark_lead_as_lost(): void
    {
        $manager = Manager::create(['name' => 'John']);
        $lead = Lead::create(['name' => 'Alice', 'phone' => '111']);

        $payload = ['duration' => 10, 'result' => 'no_answer', 'manager_id' => $manager->id];

        $this->postJson("/api/leads/{$lead->id}/calls", $payload);
        $this->postJson("/api/leads/{$lead->id}/calls", $payload);
        $response = $this->postJson("/api/leads/{$lead->id}/calls", $payload);

        $response->assertCreated()->assertJsonPath('data.lead_status', 'lost');

        $lead->refresh();
        $this->assertEquals('lost', $lead->status->value);
    }

    public function test_a_call_between_no_answers_resets_the_lost_streak(): void
    {
        $manager = Manager::create(['name' => 'John']);
        $lead = Lead::create(['name' => 'Alice', 'phone' => '111']);

        $this->postJson("/api/leads/{$lead->id}/calls", ['duration' => 10, 'result' => 'no_answer', 'manager_id' => $manager->id]);
        $this->postJson("/api/leads/{$lead->id}/calls", ['duration' => 10, 'result' => 'no_answer', 'manager_id' => $manager->id]);
        $this->postJson("/api/leads/{$lead->id}/calls", ['duration' => 10, 'result' => 'callback_later', 'manager_id' => $manager->id]);
        $response = $this->postJson("/api/leads/{$lead->id}/calls", ['duration' => 10, 'result' => 'no_answer', 'manager_id' => $manager->id]);

        $response->assertCreated()->assertJsonPath('data.lead_status', 'in_progress');
    }

    public function test_it_requires_valid_result_and_existing_manager(): void
    {
        $lead = Lead::create(['name' => 'Alice', 'phone' => '111']);

        $response = $this->postJson("/api/leads/{$lead->id}/calls", [
            'duration' => 10,
            'result' => 'invalid_result',
            'manager_id' => 999,
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['result', 'manager_id']);
    }

    public function test_it_returns_404_for_missing_lead(): void
    {
        $manager = Manager::create(['name' => 'John']);

        $response = $this->postJson('/api/leads/999/calls', [
            'duration' => 10,
            'result' => 'success',
            'manager_id' => $manager->id,
        ]);

        $response->assertNotFound();
    }
}
