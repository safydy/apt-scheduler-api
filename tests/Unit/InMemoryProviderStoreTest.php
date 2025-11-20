<?php

namespace Tests\Unit;

class InMemoryProviderStoreTest extends InMemoryStoreTestCase
{
    private $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = \App\Storage\InMemoryProviderStore::getInstance();
    }

    public function test_creates_provider_with_auto_incrementing_id(): void
    {
        $provider1 = $this->store->create([
            'name' => 'Dr. Smith',
            'email' => 'dr.smith@example.com',
            'type' => 'doctor',
        ]);

        $provider2 = $this->store->create([
            'name' => 'Jane Consultant',
            'email' => 'jane@example.com',
            'type' => 'consultant',
        ]);

        $this->assertEquals(1, $provider1['id']);
        $this->assertEquals(2, $provider2['id']);
    }

    public function test_creates_provider_with_all_fields(): void
    {
        $data = [
            'name' => 'Dr. Sarah Johnson',
            'email' => 'dr.johnson@clinic.com',
            'type' => 'doctor',
        ];

        $provider = $this->store->create($data);

        $this->assertEquals('Dr. Sarah Johnson', $provider['name']);
        $this->assertEquals('dr.johnson@clinic.com', $provider['email']);
        $this->assertEquals('doctor', $provider['type']);
        $this->assertNotNull($provider['created_at']);
        $this->assertNotNull($provider['updated_at']);
    }

    public function test_finds_provider_by_id(): void
    {
        $created = $this->store->create([
            'name' => 'Dr. Chen',
            'email' => 'dr.chen@example.com',
            'type' => 'doctor',
        ]);

        $found = $this->store->find($created['id']);

        $this->assertNotNull($found);
        $this->assertEquals('Dr. Chen', $found['name']);
    }

    public function test_returns_null_for_non_existent_provider(): void
    {
        $result = $this->store->find(999);

        $this->assertNull($result);
    }

    public function test_returns_all_providers(): void
    {
        $this->store->create([
            'name' => 'Provider 1',
            'email' => 'p1@example.com',
            'type' => 'doctor',
        ]);

        $this->store->create([
            'name' => 'Provider 2',
            'email' => 'p2@example.com',
            'type' => 'consultant',
        ]);

        $all = $this->store->all();

        $this->assertCount(2, $all);
    }

    public function test_clear_resets_store(): void
    {
        $this->store->create([
            'name' => 'Test Provider',
            'email' => 'test@example.com',
            'type' => 'doctor',
        ]);

        $this->store->clear();

        $this->assertCount(0, $this->store->all());

        // Verify ID counter resets
        $newProvider = $this->store->create([
            'name' => 'New Provider',
            'email' => 'new@example.com',
            'type' => 'doctor',
        ]);

        $this->assertEquals(1, $newProvider['id']);
    }

    public function test_defaults_type_to_doctor_if_not_provided(): void
    {
        $provider = $this->store->create([
            'name' => 'Test Provider',
            'email' => 'test@example.com',
        ]);

        $this->assertEquals('doctor', $provider['type']);
    }
}
