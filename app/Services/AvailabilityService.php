<?php

namespace App\Services;

use App\Repositories\AvailabilityRepositoryInterface;
use Illuminate\Support\Facades\Log;

class AvailabilityService
{
    public function __construct(
        private AvailabilityRepositoryInterface $availabilityRepo
    ) {}

    /**
     * Store provider availability.
     * Business logic for creating availability blocks.
     */
    public function storeAvailability(int $providerId, array $data): array
    {
        $availability = $this->availabilityRepo->create([
            'provider_id' => $providerId,
            'date' => $data['date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
        ]);

        Log::info('availability.created', [
            'provider_id' => $providerId,
            'availability_id' => $availability['id'],
            'date' => $data['date'],
        ]);

        return $availability;
    }
}
