<?php

namespace Tests\Unit;

use Carbon\Carbon;

class InMemoryAvailabilityStoreTest extends InMemoryStoreTestCase
{
    private $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = \App\Storage\InMemoryAvailabilityStore::getInstance();
    }

    public function test_creates_availability_with_auto_incrementing_id(): void
    {
        $avail1 = $this->store->create([
            'provider_id' => 1,
            'date' => '2025-01-21',
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $avail2 = $this->store->create([
            'provider_id' => 1,
            'date' => '2025-01-21',
            'start_time' => '13:00',
            'end_time' => '17:00',
        ]);

        $this->assertEquals(1, $avail1['id']);
        $this->assertEquals(2, $avail2['id']);
    }

    public function test_creates_availability_with_all_fields(): void
    {
        $data = [
            'provider_id' => 1,
            'date' => '2025-01-21',
            'start_time' => '09:00',
            'end_time' => '12:00',
        ];

        $availability = $this->store->create($data);

        $this->assertEquals(1, $availability['provider_id']);
        $this->assertEquals('2025-01-21', $availability['date']);
        $this->assertEquals('09:00', $availability['start_time']);
        $this->assertEquals('12:00', $availability['end_time']);
        $this->assertNotNull($availability['created_at']);
    }

    public function test_finds_availability_by_id(): void
    {
        $created = $this->store->create([
            'provider_id' => 1,
            'date' => '2025-01-21',
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $found = $this->store->find($created['id']);

        $this->assertNotNull($found);
        $this->assertEquals('09:00', $found['start_time']);
    }

    public function test_gets_availability_by_provider_and_date(): void
    {
        // Provider 1, Date 2025-01-21
        $this->store->create([
            'provider_id' => 1,
            'date' => '2025-01-21',
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $this->store->create([
            'provider_id' => 1,
            'date' => '2025-01-21',
            'start_time' => '13:00',
            'end_time' => '17:00',
        ]);

        // Provider 1, different date
        $this->store->create([
            'provider_id' => 1,
            'date' => '2025-01-22',
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        // Provider 2, same date
        $this->store->create([
            'provider_id' => 2,
            'date' => '2025-01-21',
            'start_time' => '14:00',
            'end_time' => '18:00',
        ]);

        $result = $this->store->getByProviderAndDate(1, '2025-01-21');

        // Should return only provider 1's availability on 2025-01-21
        $this->assertCount(2, $result);
        $this->assertEquals('09:00', $result[0]['start_time']);
        $this->assertEquals('13:00', $result[1]['start_time']);
    }

    public function test_returns_empty_array_when_no_availability_found(): void
    {
        $result = $this->store->getByProviderAndDate(999, '2025-01-21');

        $this->assertIsArray($result);
        $this->assertCount(0, $result);
    }

    public function test_returns_all_availabilities(): void
    {
        $this->store->create([
            'provider_id' => 1,
            'date' => '2025-01-21',
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $this->store->create([
            'provider_id' => 2,
            'date' => '2025-01-22',
            'start_time' => '13:00',
            'end_time' => '17:00',
        ]);

        $all = $this->store->all();

        $this->assertCount(2, $all);
    }

    public function test_clear_resets_store(): void
    {
        $this->store->create([
            'provider_id' => 1,
            'date' => '2025-01-21',
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $this->store->clear();

        $this->assertCount(0, $this->store->all());
    }
}
