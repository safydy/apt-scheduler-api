<?php

namespace App\Repositories;

use App\Storage\InMemoryAvailabilityStore;

class InMemoryAvailabilityRepository implements AvailabilityRepositoryInterface
{
    public function create(array $data): array
    {
        return InMemoryAvailabilityStore::getInstance()->create($data);
    }

    public function getByProviderAndDate(int $providerId, string $date): array
    {
        return InMemoryAvailabilityStore::getInstance()->getByProviderAndDate($providerId, $date);
    }
}
