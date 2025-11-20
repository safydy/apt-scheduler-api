<?php

namespace App\Storage;

use Carbon\Carbon;

class InMemoryAppointmentStore
{
    private static ?self $instance = null;
    private array $appointments = [];
    private int $nextId = 1;

    private function __construct() {}

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function create(array $data): array
    {
        $appointment = [
            'id' => $this->nextId++,
            'provider_id' => $data['provider_id'],
            'client_id' => $data['client_id'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'status' => $data['status'] ?? 'reserved',
            'reserved_at' => $data['reserved_at'] ?? now()->toIso8601String(),
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ];

        $this->appointments[$appointment['id']] = $appointment;
        return $appointment;
    }

    public function find(int $id): ?array
    {
        return $this->appointments[$id] ?? null;
    }

    public function update(int $id, array $data): ?array
    {
        if (!isset($this->appointments[$id])) {
            return null;
        }

        $this->appointments[$id] = array_merge(
            $this->appointments[$id],
            $data,
            ['updated_at' => now()->toIso8601String()]
        );

        return $this->appointments[$id];
    }

    public function getByProviderAndDate(int $providerId, string $date): array
    {
        return array_values(array_filter(
            $this->appointments,
            function($apt) use ($providerId, $date) {
                $aptDate = Carbon::parse($apt['start_time'])->toDateString();
                return $apt['provider_id'] === $providerId
                    && $aptDate === $date
                    && in_array($apt['status'], ['reserved', 'confirmed']);
            }
        ));
    }

    public function getConfirmedByProvider(int $providerId): array
    {
        return array_values(array_filter(
            $this->appointments,
            fn($apt) => $apt['provider_id'] === $providerId && $apt['status'] === 'confirmed'
        ));
    }

    public function getExpiredReservations(): array
    {
        $fiveMinutesAgo = now()->subMinutes(5);

        return array_values(array_filter(
            $this->appointments,
            function($apt) use ($fiveMinutesAgo) {
                return $apt['status'] === 'reserved'
                    && Carbon::parse($apt['reserved_at'])->lt($fiveMinutesAgo);
            }
        ));
    }
    public function all(): array
    {
        return array_values($this->appointments);
    }

    public function clear(): void
    {
        $this->appointments = [];
        $this->nextId = 1;
    }
}
