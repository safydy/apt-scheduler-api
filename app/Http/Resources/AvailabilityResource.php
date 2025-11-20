<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AvailabilityResource extends JsonResource
{
    /**
     * Transform availability data into consistent JSON format.
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->resource['id'],
            'provider_id' => $this->resource['provider_id'],
            'date' => $this->resource['date'],
            'start_time' => $this->resource['start_time'],
            'end_time' => $this->resource['end_time'],
            'created_at' => $this->resource['created_at'],
        ];
    }
}
