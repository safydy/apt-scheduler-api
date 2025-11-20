<?php

namespace App\Repositories;

use App\Storage\InMemoryAppointmentStore;

class InMemoryAppointmentRepository implements AppointmentRepositoryInterface
{
    public function create(array $data): array
    {
        return InMemoryAppointmentStore::getInstance()->create($data);
    }

    public function find(int $id): ?array
    {
        return InMemoryAppointmentStore::getInstance()->find($id);
    }

    public function update(int $id, array $data): ?array
    {
        return InMemoryAppointmentStore::getInstance()->update($id, $data);
    }

    public function getByProviderAndDate(int $providerId, string $date): array
    {
        return InMemoryAppointmentStore::getInstance()->getByProviderAndDate($providerId, $date);
    }

    public function getConfirmedByProvider(int $providerId): array
    {
        return InMemoryAppointmentStore::getInstance()->getConfirmedByProvider($providerId);
    }

    public function getExpiredReservations(): array
    {
        return InMemoryAppointmentStore::getInstance()->getExpiredReservations();
    }
}
