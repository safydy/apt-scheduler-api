<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Storage\InMemoryProviderStore;
use App\Storage\InMemoryClientStore;
use App\Storage\InMemoryAvailabilityStore;
use App\Storage\InMemoryAppointmentStore;

abstract class InMemoryStoreTestCase extends TestCase
{
    /**
     * Clear all in-memory stores before each test to ensure isolation.
     */
    protected function setUp(): void
    {
        parent::setUp();

        InMemoryProviderStore::getInstance()->clear();
        InMemoryClientStore::getInstance()->clear();
        InMemoryAvailabilityStore::getInstance()->clear();
        InMemoryAppointmentStore::getInstance()->clear();
    }
}
