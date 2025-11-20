<?php

namespace App\Storage;

class InMemoryAvailabilityStore
{
    private static ?self $instance = null;
    private array $availabilities = [];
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
        $availability = [
            'id' => $this->nextId++,
            'provider_id' => $data['provider_id'],
            'date' => $data['date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ];

        $this->availabilities[$availability['id']] = $availability;
        return $availability;
    }

    public function find(int $id): ?array
    {
        return $this->availabilities[$id] ?? null;
    }

    public function getByProviderAndDate(int $providerId, string $date): array
    {
        return array_values(array_filter(
            $this->availabilities,
            fn($a) => $a['provider_id'] === $providerId && $a['date'] === $date
        ));
    }

    public function all(): array
    {
        return array_values($this->availabilities);
    }

    public function clear(): void
    {
        $this->availabilities = [];
        $this->nextId = 1;
    }
}
