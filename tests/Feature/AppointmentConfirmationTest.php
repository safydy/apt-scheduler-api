<?php

namespace Tests\Feature;

use App\Storage\InMemoryAppointmentStore;

class AppointmentConfirmationTest extends ApiTestCase
{
    public function test_client_can_confirm_reserved_appointment(): void
    {
        $provider = $this->createProvider();
        $client = $this->createClient();

        $appointment = $this->createAppointment($provider['id'], $client['id'], [
            'status' => 'reserved',
            'reserved_at' => now()->toIso8601String(),
        ]);

        $payload = ['client_id' => $client['id']];

        $response = $this->postJson("/api/v1/appointments/{$appointment['id']}/confirm", $payload);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.id', $appointment['id']);

        // Verify in store
        $stored = InMemoryAppointmentStore::getInstance()->find($appointment['id']);
        $this->assertEquals('confirmed', $stored['status']);
    }

    public function test_cannot_confirm_expired_reservation(): void
    {
        $provider = $this->createProvider();
        $client = $this->createClient();

        // Create appointment reserved 10 minutes ago (expired)
        $appointment = $this->createAppointment($provider['id'], $client['id'], [
            'status' => 'reserved',
            'reserved_at' => now()->subMinutes(10)->toIso8601String(),
        ]);

        $payload = ['client_id' => $client['id']];

        $response = $this->postJson("/api/v1/appointments/{$appointment['id']}/confirm", $payload);

        $response->assertStatus(400)
            ->assertJsonFragment(['error' => 'This reservation has expired.']);

        // Verify status changed to expired
        $stored = InMemoryAppointmentStore::getInstance()->find($appointment['id']);
        $this->assertEquals('expired', $stored['status']);
    }

    public function test_cannot_confirm_with_wrong_client(): void
    {
        $provider = $this->createProvider();
        $client1 = $this->createClient(['email' => 'client1@test.com']);
        $client2 = $this->createClient(['email' => 'client2@test.com']);

        $appointment = $this->createAppointment($provider['id'], $client1['id'], [
            'status' => 'reserved',
            'reserved_at' => now()->toIso8601String(),
        ]);

        // Try to confirm with different client
        $payload = ['client_id' => $client2['id']];

        $response = $this->postJson("/api/v1/appointments/{$appointment['id']}/confirm", $payload);

        $response->assertStatus(400)
            ->assertJsonFragment(['error' => 'You are not authorized to confirm this appointment.']);
    }

    public function test_cannot_confirm_already_confirmed_appointment(): void
    {
        $provider = $this->createProvider();
        $client = $this->createClient();

        $appointment = $this->createAppointment($provider['id'], $client['id'], [
            'status' => 'confirmed',
        ]);

        $payload = ['client_id' => $client['id']];

        $response = $this->postJson("/api/v1/appointments/{$appointment['id']}/confirm", $payload);

        $response->assertStatus(400)
            ->assertJsonFragment(['error' => 'This appointment is not in a reserved state.']);
    }

    public function test_cannot_confirm_non_existent_appointment(): void
    {
        $client = $this->createClient();

        $response = $this->postJson("/api/v1/appointments/999/confirm", [
            'client_id' => $client['id'],
        ]);

        $response->assertStatus(400)
            ->assertJsonFragment(['error' => 'Appointment not found.']);
    }

    public function test_confirmation_requires_client_id(): void
    {
        $response = $this->postJson("/api/v1/appointments/1/confirm", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['client_id']);
    }
}
