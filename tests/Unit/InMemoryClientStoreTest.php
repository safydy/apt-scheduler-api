<?php

namespace Tests\Unit;

class InMemoryClientStoreTest extends InMemoryStoreTestCase
{
    private $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = \App\Storage\InMemoryClientStore::getInstance();
    }

    public function test_creates_client_with_auto_incrementing_id(): void
    {
        $client1 = $this->store->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);

        $client2 = $this->store->create([
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
        ]);

        $this->assertEquals(1, $client1['id']);
        $this->assertEquals(2, $client2['id']);
    }

    public function test_creates_client_with_all_fields(): void
    {
        $data = [
            'name' => 'Alice Williams',
            'email' => 'alice@example.com',
        ];

        $client = $this->store->create($data);

        $this->assertEquals('Alice Williams', $client['name']);
        $this->assertEquals('alice@example.com', $client['email']);
        $this->assertNotNull($client['created_at']);
        $this->assertNotNull($client['updated_at']);
    }

    public function test_finds_client_by_id(): void
    {
        $created = $this->store->create([
            'name' => 'Bob Brown',
            'email' => 'bob@example.com',
        ]);

        $found = $this->store->find($created['id']);

        $this->assertNotNull($found);
        $this->assertEquals('Bob Brown', $found['name']);
    }

    public function test_returns_null_for_non_existent_client(): void
    {
        $result = $this->store->find(999);

        $this->assertNull($result);
    }

    public function test_returns_all_clients(): void
    {
        $this->store->create(['name' => 'Client 1', 'email' => 'c1@example.com']);
        $this->store->create(['name' => 'Client 2', 'email' => 'c2@example.com']);
        $this->store->create(['name' => 'Client 3', 'email' => 'c3@example.com']);

        $all = $this->store->all();

        $this->assertCount(3, $all);
    }

    public function test_clear_resets_store(): void
    {
        $this->store->create(['name' => 'Test Client', 'email' => 'test@example.com']);

        $this->store->clear();

        $this->assertCount(0, $this->store->all());
    }
}
