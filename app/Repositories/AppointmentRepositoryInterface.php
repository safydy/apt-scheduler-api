<?php

namespace App\Repositories;

interface AppointmentRepositoryInterface
{
    public function create(array $data): array;

    public function find(int $id): ?array;

    public function update(int $id, array $data): ?array;

    public function getByProviderAndDate(int $providerId, string $date): array;

    public function getConfirmedByProvider(int $providerId): array;

    public function getExpiredReservations(): array;
}
