<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Storage\InMemoryProviderStore;
use App\Storage\InMemoryClientStore;
use App\Storage\InMemoryAvailabilityStore;
use App\Storage\InMemoryAppointmentStore;

abstract class ApiTestCase extends TestCase
{
    /**
     * Clear all in-memory stores before each test to ensure isolation.
     * Automatically seed basic data needed for most tests.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Clear all stores
        InMemoryProviderStore::getInstance()->clear();
        InMemoryClientStore::getInstance()->clear();
        InMemoryAvailabilityStore::getInstance()->clear();
        InMemoryAppointmentStore::getInstance()->clear();
    }

    /**
     * Create a test provider.
     */
    protected function createProvider(array $overrides = []): array
    {
        return InMemoryProviderStore::getInstance()->create(array_merge([
            'name' => 'Dr. Test Provider',
            'email' => 'provider@test.com',
            'type' => 'doctor',
        ], $overrides));
    }

    /**
     * Create a test client.
     */
    protected function createClient(array $overrides = []): array
    {
        return InMemoryClientStore::getInstance()->create(array_merge([
            'name' => 'Test Client',
            'email' => 'client@test.com',
        ], $overrides));
    }

    /**
     * Create test availability.
     */
    protected function createAvailability(int $providerId, array $overrides = []): array
    {
        $tomorrow = now()->addDay()->toDateString();

        return InMemoryAvailabilityStore::getInstance()->create(array_merge([
            'provider_id' => $providerId,
            'date' => $tomorrow,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ], $overrides));
    }

    /**
     * Create test appointment.
     */
    protected function createAppointment(int $providerId, int $clientId, array $overrides = []): array
    {
        $tomorrow = now()->addDay();

        return InMemoryAppointmentStore::getInstance()->create(array_merge([
            'provider_id' => $providerId,
            'client_id' => $clientId,
            'start_time' => $tomorrow->setTime(9, 0, 0)->toIso8601String(),
            'end_time' => $tomorrow->setTime(9, 15, 0)->toIso8601String(),
            'status' => 'reserved',
            'reserved_at' => now()->toIso8601String(),
        ], $overrides));
    }
}
