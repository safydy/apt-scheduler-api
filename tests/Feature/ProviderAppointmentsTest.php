<?php

namespace Tests\Feature;

class ProviderAppointmentsTest extends ApiTestCase
{
    public function test_provider_can_view_confirmed_appointments(): void
    {
        $provider = $this->createProvider();
        $client1 = $this->createClient(['email' => 'client1@test.com']);
        $client2 = $this->createClient(['email' => 'client2@test.com']);

        // Create 2 confirmed appointments
        $this->createAppointment($provider['id'], $client1['id'], ['status' => 'confirmed']);
        $this->createAppointment($provider['id'], $client2['id'], ['status' => 'confirmed']);

        // Create 1 reserved appointment (should NOT appear)
        $this->createAppointment($provider['id'], $client1['id'], ['status' => 'reserved']);

        $response = $this->getJson("/api/v1/providers/{$provider['id']}/appointments");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'provider_id',
                        'client_id',
                        'client_name',
                        'client_email',
                        'start_time',
                        'end_time',
                        'status',
                        'created_at',
                    ]
                ]
            ]);

        // Verify all returned appointments are confirmed
        foreach ($response->json('data') as $apt) {
            $this->assertEquals('confirmed', $apt['status']);
        }
    }

    public function test_provider_sees_client_information_in_appointments(): void
    {
        $provider = $this->createProvider();
        $client = $this->createClient([
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);

        $this->createAppointment($provider['id'], $client['id'], ['status' => 'confirmed']);

        $response = $this->getJson("/api/v1/providers/{$provider['id']}/appointments");

        $response->assertStatus(200)
            ->assertJsonPath('data.0.client_name', 'John Doe')
            ->assertJsonPath('data.0.client_email', 'john@example.com');
    }

    public function test_returns_empty_array_when_no_confirmed_appointments(): void
    {
        $provider = $this->createProvider();

        $response = $this->getJson("/api/v1/providers/{$provider['id']}/appointments");

        $response->assertStatus(200)
            ->assertJson(['data' => []]);
    }

    public function test_provider_only_sees_own_appointments(): void
    {
        $provider1 = $this->createProvider(['email' => 'provider1@test.com']);
        $provider2 = $this->createProvider(['email' => 'provider2@test.com']);
        $client = $this->createClient();

        // Provider 1's appointment
        $this->createAppointment($provider1['id'], $client['id'], ['status' => 'confirmed']);

        // Provider 2's appointment
        $this->createAppointment($provider2['id'], $client['id'], ['status' => 'confirmed']);

        $response = $this->getJson("/api/v1/providers/{$provider1['id']}/appointments");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.provider_id', $provider1['id']);
    }

    public function test_error_when_provider_not_found(): void
    {
        $response = $this->getJson("/api/v1/providers/999/appointments");

        $response->assertStatus(400)
            ->assertJsonFragment(['error' => 'Provider not found.']);
    }
}
