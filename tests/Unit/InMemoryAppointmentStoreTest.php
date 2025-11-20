<?php

namespace Tests\Unit;

use Carbon\Carbon;

class InMemoryAppointmentStoreTest extends InMemoryStoreTestCase
{
    private $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = \App\Storage\InMemoryAppointmentStore::getInstance();
    }

    public function test_creates_appointment_with_auto_incrementing_id(): void
    {
        $apt1 = $this->store->create([
            'provider_id' => 1,
            'client_id' => 1,
            'start_time' => '2025-01-21T09:00:00+00:00',
            'end_time' => '2025-01-21T09:15:00+00:00',
            'status' => 'reserved',
        ]);

        $apt2 = $this->store->create([
            'provider_id' => 1,
            'client_id' => 2,
            'start_time' => '2025-01-21T09:15:00+00:00',
            'end_time' => '2025-01-21T09:30:00+00:00',
            'status' => 'reserved',
        ]);

        $this->assertEquals(1, $apt1['id']);
        $this->assertEquals(2, $apt2['id']);
    }

    public function test_creates_appointment_with_all_fields(): void
    {
        $data = [
            'provider_id' => 1,
            'client_id' => 3,
            'start_time' => '2025-01-21T09:00:00+00:00',
            'end_time' => '2025-01-21T09:15:00+00:00',
            'status' => 'reserved',
            'reserved_at' => now()->toIso8601String(),
        ];

        $appointment = $this->store->create($data);

        $this->assertEquals(1, $appointment['provider_id']);
        $this->assertEquals(3, $appointment['client_id']);
        $this->assertEquals('2025-01-21T09:00:00+00:00', $appointment['start_time']);
        $this->assertEquals('reserved', $appointment['status']);
        $this->assertNotNull($appointment['reserved_at']);
        $this->assertNotNull($appointment['created_at']);
    }

    public function test_defaults_status_to_reserved(): void
    {
        $appointment = $this->store->create([
            'provider_id' => 1,
            'client_id' => 1,
            'start_time' => '2025-01-21T09:00:00+00:00',
            'end_time' => '2025-01-21T09:15:00+00:00',
        ]);

        $this->assertEquals('reserved', $appointment['status']);
    }

    public function test_finds_appointment_by_id(): void
    {
        $created = $this->store->create([
            'provider_id' => 1,
            'client_id' => 1,
            'start_time' => '2025-01-21T09:00:00+00:00',
            'end_time' => '2025-01-21T09:15:00+00:00',
            'status' => 'reserved',
        ]);

        $found = $this->store->find($created['id']);

        $this->assertNotNull($found);
        $this->assertEquals('2025-01-21T09:00:00+00:00', $found['start_time']);
    }

    public function test_updates_appointment(): void
    {
        $appointment = $this->store->create([
            'provider_id' => 1,
            'client_id' => 1,
            'start_time' => '2025-01-21T09:00:00+00:00',
            'end_time' => '2025-01-21T09:15:00+00:00',
            'status' => 'reserved',
        ]);

        // Wait for 1 second
        sleep(1);

        $updated = $this->store->update($appointment['id'], [
            'status' => 'confirmed',
        ]);

        $this->assertEquals('confirmed', $updated['status']);
        $this->assertNotEquals($appointment['updated_at'], $updated['updated_at']);
    }

    public function test_returns_null_when_updating_non_existent_appointment(): void
    {
        $result = $this->store->update(999, ['status' => 'confirmed']);

        $this->assertNull($result);
    }

    public function test_gets_appointments_by_provider_and_date(): void
    {
        // Provider 1, Date 2025-01-21, Reserved
        $this->store->create([
            'provider_id' => 1,
            'client_id' => 1,
            'start_time' => '2025-01-21T09:00:00+00:00',
            'end_time' => '2025-01-21T09:15:00+00:00',
            'status' => 'reserved',
        ]);

        // Provider 1, Date 2025-01-21, Confirmed
        $this->store->create([
            'provider_id' => 1,
            'client_id' => 2,
            'start_time' => '2025-01-21T10:00:00+00:00',
            'end_time' => '2025-01-21T10:15:00+00:00',
            'status' => 'confirmed',
        ]);

        // Provider 1, Date 2025-01-21, Expired (should NOT be included)
        $this->store->create([
            'provider_id' => 1,
            'client_id' => 3,
            'start_time' => '2025-01-21T11:00:00+00:00',
            'end_time' => '2025-01-21T11:15:00+00:00',
            'status' => 'expired',
        ]);

        // Provider 1, different date
        $this->store->create([
            'provider_id' => 1,
            'client_id' => 4,
            'start_time' => '2025-01-22T09:00:00+00:00',
            'end_time' => '2025-01-22T09:15:00+00:00',
            'status' => 'confirmed',
        ]);

        // Provider 2, same date
        $this->store->create([
            'provider_id' => 2,
            'client_id' => 5,
            'start_time' => '2025-01-21T09:00:00+00:00',
            'end_time' => '2025-01-21T09:15:00+00:00',
            'status' => 'confirmed',
        ]);

        $result = $this->store->getByProviderAndDate(1, '2025-01-21');

        // Should return only provider 1's reserved/confirmed appointments on 2025-01-21
        $this->assertCount(2, $result);
    }

    public function test_gets_confirmed_appointments_by_provider(): void
    {
        // Provider 1, confirmed
        $this->store->create([
            'provider_id' => 1,
            'client_id' => 1,
            'start_time' => '2025-01-21T09:00:00+00:00',
            'end_time' => '2025-01-21T09:15:00+00:00',
            'status' => 'confirmed',
        ]);

        // Provider 1, reserved (should NOT be included)
        $this->store->create([
            'provider_id' => 1,
            'client_id' => 2,
            'start_time' => '2025-01-21T10:00:00+00:00',
            'end_time' => '2025-01-21T10:15:00+00:00',
            'status' => 'reserved',
        ]);

        // Provider 2, confirmed
        $this->store->create([
            'provider_id' => 2,
            'client_id' => 3,
            'start_time' => '2025-01-21T09:00:00+00:00',
            'end_time' => '2025-01-21T09:15:00+00:00',
            'status' => 'confirmed',
        ]);

        $result = $this->store->getConfirmedByProvider(1);

        // Should return only provider 1's confirmed appointments
        $this->assertCount(1, $result);
        $this->assertEquals('confirmed', $result[0]['status']);
    }

    public function test_gets_expired_reservations(): void
    {
        $tenMinutesAgo = now()->subMinutes(10)->toIso8601String();
        $twoMinutesAgo = now()->subMinutes(2)->toIso8601String();

        // Expired reservation (10 minutes old)
        $this->store->create([
            'provider_id' => 1,
            'client_id' => 1,
            'start_time' => '2025-01-21T09:00:00+00:00',
            'end_time' => '2025-01-21T09:15:00+00:00',
            'status' => 'reserved',
            'reserved_at' => $tenMinutesAgo,
        ]);

        // Fresh reservation (2 minutes old, should NOT be included)
        $this->store->create([
            'provider_id' => 1,
            'client_id' => 2,
            'start_time' => '2025-01-21T10:00:00+00:00',
            'end_time' => '2025-01-21T10:15:00+00:00',
            'status' => 'reserved',
            'reserved_at' => $twoMinutesAgo,
        ]);

        // Already confirmed (should NOT be included)
        $this->store->create([
            'provider_id' => 1,
            'client_id' => 3,
            'start_time' => '2025-01-21T11:00:00+00:00',
            'end_time' => '2025-01-21T11:15:00+00:00',
            'status' => 'confirmed',
            'reserved_at' => $tenMinutesAgo,
        ]);

        $result = $this->store->getExpiredReservations();

        // Should return only the 10-minute-old reserved appointment
        $this->assertCount(1, $result);
        $this->assertEquals($tenMinutesAgo, $result[0]['reserved_at']);
    }

    public function test_clear_resets_store(): void
    {
        $this->store->create([
            'provider_id' => 1,
            'client_id' => 1,
            'start_time' => '2025-01-21T09:00:00+00:00',
            'end_time' => '2025-01-21T09:15:00+00:00',
            'status' => 'reserved',
        ]);

        $this->store->clear();

        $this->assertCount(0, $this->store->all());
    }
}
