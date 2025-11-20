<?php

namespace App\Storage;

class InMemoryProviderStore
{
    private static ?self $instance = null;
    private array $providers = [];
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
        $provider = [
            'id' => $this->nextId++,
            'name' => $data['name'],
            'email' => $data['email'],
            'type' => $data['type'] ?? 'doctor',
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ];

        $this->providers[$provider['id']] = $provider;
        return $provider;
    }

    public function find(int $id): ?array
    {
        return $this->providers[$id] ?? null;
    }

    public function all(): array
    {
        return array_values($this->providers);
    }

    public function clear(): void
    {
        $this->providers = [];
        $this->nextId = 1;
    }
}
