<?php

namespace Tests\Feature;

use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_lead(): void
    {
        $response = $this->postJson('/api/leads', [
            'name' => 'Alice',
            'phone' => '111222333',
        ]);

        $response->assertCreated()->assertJson([
            'data' => [
                'name' => 'Alice',
                'phone' => '111222333',
                'status' => 'new',
                'manager_id' => null,
            ],
        ]);

        $this->assertDatabaseHas('leads', [
            'name' => 'Alice',
            'phone' => '111222333',
            'status' => 'new',
        ]);
    }

    public function test_it_requires_name_and_phone(): void
    {
        $response = $this->postJson('/api/leads', []);

        $response->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone']);
    }

    public function test_status_cannot_be_set_directly_via_api(): void
    {
        $response = $this->postJson('/api/leads', [
            'name' => 'Bob',
            'phone' => '444555666',
            'status' => 'won',
        ]);

        $response->assertCreated()->assertJsonPath('data.status', 'new');

        $lead = Lead::first();
        $this->assertEquals('new', $lead->status->value);
    }
}
