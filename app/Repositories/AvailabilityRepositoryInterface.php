<?php

namespace App\Repositories;

interface AvailabilityRepositoryInterface
{
    public function create(array $data): array;

    public function getByProviderAndDate(int $providerId, string $date): array;
}
