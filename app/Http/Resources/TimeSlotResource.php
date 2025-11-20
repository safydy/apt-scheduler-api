<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TimeSlotResource extends JsonResource
{
    /**
     * Transform time slot (ISO8601 string) into JSON format.
     */
    public function toArray($request): array
    {
        return [
            'start_time' => $this->resource,
        ];
    }
}
