<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Storage\InMemoryClientStore;

class AppointmentResource extends JsonResource
{
    /**
     * Transform appointment data into consistent JSON format.
     * Includes client information for provider's appointment list.
     */
    public function toArray($request): array
    {
        // Fetch client info to avoid N+1 pattern, as InMemoryClientStore is a singleton
        $client = InMemoryClientStore::getInstance()->find($this->resource['client_id']);

        return [
            'id' => $this->resource['id'],
            'provider_id' => $this->resource['provider_id'],
            'client_id' => $this->resource['client_id'],
            'client_name' => $client ? $client['name'] : null,
            'client_email' => $client ? $client['email'] : null,
            'start_time' => $this->resource['start_time'],
            'end_time' => $this->resource['end_time'],
            'status' => $this->resource['status'],
            'reserved_at' => $this->resource['reserved_at'] ?? null,
            'created_at' => $this->resource['created_at'],
        ];
    }
}
