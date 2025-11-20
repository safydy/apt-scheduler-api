<?php

namespace Tests\Feature;

use App\Storage\InMemoryAppointmentStore;
use Carbon\Carbon;

class AppointmentReservationTest extends ApiTestCase
{
    public function test_client_can_reserve_an_appointment(): void
    {
        $provider = $this->createProvider();
        $client = $this->createClient();
        $tomorrow = now()->addDay();

        $this->createAvailability($provider['id'], [
            'date' => $tomorrow->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        $startTime = $tomorrow->setTime(9, 0, 0)->toIso8601String();

        $payload = [
            'provider_id' => $provider['id'],
            'client_id' => $client['id'],
            'start_time' => $startTime,
        ];

        $response = $this->postJson('/api/v1/appointments/reserve', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'provider_id',
                    'client_id',
                    'start_time',
                    'end_time',
                    'status',
                    'reserved_at',
                    'created_at',
                ]
            ])
            ->assertJsonPath('data.status', 'reserved')
            ->assertJsonPath('data.provider_id', $provider['id'])
            ->assertJsonPath('data.client_id', $client['id']);

        // Verify stored in memory
        $stored = InMemoryAppointmentStore::getInstance()->all();
        $this->assertCount(1, $stored);
        $this->assertEquals('reserved', $stored[0]['status']);
    }

    public function test_cannot_reserve_same_slot_twice(): void
    {
        $provider = $this->createProvider();
        $client1 = $this->createClient(['email' => 'client1@test.com']);
        $client2 = $this->createClient(['email' => 'client2@test.com']);
        $tomorrow = now()->addDay();

        $this->createAvailability($provider['id'], [
            'date' => $tomorrow->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        $startTime = $tomorrow->setTime(9, 0, 0)->toIso8601String();

        // First client reserves successfully
        $this->postJson('/api/v1/appointments/reserve', [
            'provider_id' => $provider['id'],
            'client_id' => $client1['id'],
            'start_time' => $startTime,
        ])->assertStatus(201);

        // Second client tries same slot - should fail
        $response = $this->postJson('/api/v1/appointments/reserve', [
            'provider_id' => $provider['id'],
            'client_id' => $client2['id'],
            'start_time' => $startTime,
        ]);

        $response->assertStatus(409)
            ->assertJsonFragment(['error' => 'This time slot is no longer available.']);
    }

    public function test_cannot_reserve_slot_outside_availability(): void
    {
        $provider = $this->createProvider();
        $client = $this->createClient();
        $tomorrow = now()->addDay();

        $this->createAvailability($provider['id'], [
            'date' => $tomorrow->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        // Try to reserve at 14:00 (outside availability)
        $startTime = $tomorrow->setTime(14, 0, 0)->toIso8601String();

        $response = $this->postJson('/api/v1/appointments/reserve', [
            'provider_id' => $provider['id'],
            'client_id' => $client['id'],
            'start_time' => $startTime,
        ]);

        $response->assertStatus(409)
            ->assertJsonFragment(['error' => 'This time slot is not available.']);
    }

    public function test_reservation_requires_all_fields(): void
    {
        $response = $this->postJson('/api/v1/appointments/reserve', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['provider_id', 'client_id', 'start_time']);
    }

    public function test_cannot_reserve_appointment_in_past(): void
    {
        $provider = $this->createProvider();
        $client = $this->createClient();

        $pastTime = now()->subHour()->toIso8601String();

        $response = $this->postJson('/api/v1/appointments/reserve', [
            'provider_id' => $provider['id'],
            'client_id' => $client['id'],
            'start_time' => $pastTime,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['start_time']);
    }

    public function test_cannot_reserve_with_non_existent_provider(): void
    {
        $client = $this->createClient();
        $tomorrow = now()->addDay()->setTime(9, 0, 0)->toIso8601String();

        $response = $this->postJson('/api/v1/appointments/reserve', [
            'provider_id' => 999, // Non-existent
            'client_id' => $client['id'],
            'start_time' => $tomorrow,
        ]);

        $response->assertStatus(409)
            ->assertJsonFragment(['error' => 'Provider not found.']);
    }

    public function test_cannot_reserve_with_non_existent_client(): void
    {
        $provider = $this->createProvider();
        $tomorrow = now()->addDay()->setTime(9, 0, 0)->toIso8601String();

        $response = $this->postJson('/api/v1/appointments/reserve', [
            'provider_id' => $provider['id'],
            'client_id' => 999, // Non-existent
            'start_time' => $tomorrow,
        ]);

        $response->assertStatus(409)
            ->assertJsonFragment(['error' => 'Client not found.']);
    }
}
