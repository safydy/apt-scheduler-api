<?php

namespace Tests\Feature;

use App\Storage\InMemoryAvailabilityStore;

class ProviderAvailabilityTest extends ApiTestCase
{
    public function test_provider_can_submit_availability(): void
    {
        $provider = $this->createProvider();
        $tomorrow = now()->addDay()->toDateString();

        $payload = [
            'provider_id' => $provider['id'],
            'date' => $tomorrow,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ];

        $response = $this->postJson('/api/v1/providers/availability', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'provider_id',
                    'date',
                    'start_time',
                    'end_time',
                    'created_at',
                ]
            ])
            ->assertJsonPath('data.provider_id', $provider['id'])
            ->assertJsonPath('data.date', $tomorrow)
            ->assertJsonPath('data.start_time', '09:00')
            ->assertJsonPath('data.end_time', '12:00');

        // Verify in store
        $stored = InMemoryAvailabilityStore::getInstance()
            ->getByProviderAndDate($provider['id'], $tomorrow);
        $this->assertCount(1, $stored);
    }

    public function test_availability_validation_fails_if_end_time_before_start_time(): void
    {
        $provider = $this->createProvider();

        $payload = [
            'provider_id' => $provider['id'],
            'date' => now()->addDay()->toDateString(),
            'start_time' => '12:00',
            'end_time' => '09:00', // Invalid: before start time
        ];

        $response = $this->postJson('/api/v1/providers/availability', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['end_time']);
    }

    public function test_availability_validation_fails_if_date_is_in_past(): void
    {
        $provider = $this->createProvider();

        $payload = [
            'provider_id' => $provider['id'],
            'date' => '2020-01-01', // Past date
            'start_time' => '09:00',
            'end_time' => '12:00',
        ];

        $response = $this->postJson('/api/v1/providers/availability', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }

    public function test_availability_requires_all_fields(): void
    {
        $response = $this->postJson('/api/v1/providers/availability', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['provider_id', 'date', 'start_time', 'end_time']);
    }

    public function test_provider_can_submit_multiple_availability_blocks_same_day(): void
    {
        $provider = $this->createProvider();
        $tomorrow = now()->addDay()->toDateString();

        // Morning availability
        $this->postJson('/api/v1/providers/availability', [
            'provider_id' => $provider['id'],
            'date' => $tomorrow,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ])->assertStatus(201);

        // Afternoon availability
        $this->postJson('/api/v1/providers/availability', [
            'provider_id' => $provider['id'],
            'date' => $tomorrow,
            'start_time' => '13:00',
            'end_time' => '17:00',
        ])->assertStatus(201);

        // Verify both stored
        $stored = InMemoryAvailabilityStore::getInstance()
            ->getByProviderAndDate($provider['id'], $tomorrow);
        $this->assertCount(2, $stored);
    }
}
