<?php

namespace App\Storage;

class InMemoryClientStore
{
    private static ?self $instance = null;
    private array $clients = [];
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
        $client = [
            'id' => $this->nextId++,
            'name' => $data['name'],
            'email' => $data['email'],
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ];

        $this->clients[$client['id']] = $client;
        return $client;
    }

    public function find(int $id): ?array
    {
        return $this->clients[$id] ?? null;
    }

    public function all(): array
    {
        return array_values($this->clients);
    }

    public function clear(): void
    {
        $this->clients = [];
        $this->nextId = 1;
    }
}
