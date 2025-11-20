<?php

namespace Tests\Feature;

use Carbon\Carbon;

class AvailableSlotsTest extends ApiTestCase
{
    public function test_client_can_see_available_slots(): void
    {
        $provider = $this->createProvider();
        $tomorrow = now()->addDay()->toDateString();

        // Create availability: 09:00 - 10:00 (4 slots of 15 min each)
        $this->createAvailability($provider['id'], [
            'date' => $tomorrow,
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        $response = $this->getJson("/api/v1/appointments/available-slots?provider_id={$provider['id']}&date={$tomorrow}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['start_time']
                ]
            ]);

        // Should have 4 slots: 09:00, 09:15, 09:30, 09:45
        $this->assertCount(4, $response->json('data'));
    }

    public function test_available_slots_shows_15_minute_intervals(): void
    {
        $provider = $this->createProvider();
        $tomorrow = now()->addDay()->toDateString();

        $this->createAvailability($provider['id'], [
            'date' => $tomorrow,
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        $response = $this->getJson("/api/v1/appointments/available-slots?provider_id={$provider['id']}&date={$tomorrow}");

        $slots = $response->json('data');
        $times = array_map(function($slot) {
            return Carbon::parse($slot['start_time'])->format('H:i');
        }, $slots);

        $this->assertEquals(['09:00', '09:15', '09:30', '09:45'], $times);
    }

    public function test_available_slots_combines_multiple_availability_blocks(): void
    {
        $provider = $this->createProvider();
        $tomorrow = now()->addDay()->toDateString();

        // Morning: 09:00 - 10:00 (4 slots)
        $this->createAvailability($provider['id'], [
            'date' => $tomorrow,
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        // Afternoon: 13:00 - 14:00 (4 slots)
        $this->createAvailability($provider['id'], [
            'date' => $tomorrow,
            'start_time' => '13:00',
            'end_time' => '14:00',
        ]);

        $response = $this->getJson("/api/v1/appointments/available-slots?provider_id={$provider['id']}&date={$tomorrow}");

        // Should have 8 total slots
        $this->assertCount(8, $response->json('data'));
    }

    public function test_reserved_slot_is_not_available(): void
    {
        $provider = $this->createProvider();
        $client = $this->createClient();
        $tomorrow = now()->addDay();

        $this->createAvailability($provider['id'], [
            'date' => $tomorrow->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        // Reserve the 09:15 slot
        $this->createAppointment($provider['id'], $client['id'], [
            'start_time' => $tomorrow->setTime(9, 15, 0)->toIso8601String(),
            'end_time' => $tomorrow->setTime(9, 30, 0)->toIso8601String(),
            'status' => 'reserved',
        ]);

        $response = $this->getJson("/api/v1/appointments/available-slots?provider_id={$provider['id']}&date={$tomorrow->toDateString()}");

        $slots = $response->json('data');

        // Should have 3 slots now (09:00, 09:30, 09:45), not 4
        $this->assertCount(3, $slots);

        $times = array_map(fn($slot) => Carbon::parse($slot['start_time'])->format('H:i'), $slots);
        $this->assertNotContains('09:15', $times);
    }

    public function test_confirmed_slot_is_not_available(): void
    {
        $provider = $this->createProvider();
        $client = $this->createClient();
        $tomorrow = now()->addDay();

        $this->createAvailability($provider['id'], [
            'date' => $tomorrow->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        // Confirmed appointment at 09:00
        $this->createAppointment($provider['id'], $client['id'], [
            'start_time' => $tomorrow->setTime(9, 0, 0)->toIso8601String(),
            'end_time' => $tomorrow->setTime(9, 15, 0)->toIso8601String(),
            'status' => 'confirmed',
        ]);

        $response = $this->getJson("/api/v1/appointments/available-slots?provider_id={$provider['id']}&date={$tomorrow->toDateString()}");

        $slots = $response->json('data');

        // Should have 3 slots (09:15, 09:30, 09:45)
        $this->assertCount(3, $slots);
    }

    public function test_expired_slot_becomes_available_again(): void
    {
        $provider = $this->createProvider();
        $client = $this->createClient();
        $tomorrow = now()->addDay();

        $this->createAvailability($provider['id'], [
            'date' => $tomorrow->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        // Expired appointment at 09:00 (should NOT block the slot)
        $this->createAppointment($provider['id'], $client['id'], [
            'start_time' => $tomorrow->setTime(9, 0, 0)->toIso8601String(),
            'end_time' => $tomorrow->setTime(9, 15, 0)->toIso8601String(),
            'status' => 'expired',
        ]);

        $response = $this->getJson("/api/v1/appointments/available-slots?provider_id={$provider['id']}&date={$tomorrow->toDateString()}");

        $slots = $response->json('data');

        // Should have all 4 slots since expired doesn't block
        $this->assertCount(4, $slots);
    }

    public function test_returns_empty_when_no_availability(): void
    {
        $provider = $this->createProvider();
        $tomorrow = now()->addDay()->toDateString();

        $response = $this->getJson("/api/v1/appointments/available-slots?provider_id={$provider['id']}&date={$tomorrow}");

        $response->assertStatus(200)
            ->assertJson(['data' => []]);
    }

    public function test_validation_fails_without_provider_id(): void
    {
        $response = $this->getJson("/api/v1/appointments/available-slots?date=2025-01-21");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['provider_id']);
    }

    public function test_validation_fails_without_date(): void
    {
        $response = $this->getJson("/api/v1/appointments/available-slots?provider_id=1");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }
}
