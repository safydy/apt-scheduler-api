<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAvailabilityRequest;
use App\Http\Resources\AvailabilityResource;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Exception;

class ProviderAvailabilityController extends Controller
{
    public function __construct(
        private AvailabilityService $availabilityService
    ) {}

    /**
     * Store provider availability.
     * POST /api/v1/providers/availability
     *
     * Request body:
     * {
     *   "provider_id": 1,
     *   "date": "2025-01-21",
     *   "start_time": "09:00",
     *   "end_time": "12:00"
     * }
     */
    public function store(StoreAvailabilityRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $providerId = $data['provider_id'];

            $availability = $this->availabilityService->storeAvailability($providerId, $data);

            return (new AvailabilityResource($availability))
                ->response()
                ->setStatusCode(201);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Unable to create availability.',
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}
