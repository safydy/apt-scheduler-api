<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;
use Exception;

class ProviderAppointmentController extends Controller
{
    public function __construct(
        private AppointmentService $appointmentService
    ) {}

    /**
     * Get all confirmed appointments for a provider.
     * GET /api/v1/providers/{providerId}/appointments
     */
    public function index(int $providerId): JsonResponse
    {
        try {
            $appointments = $this->appointmentService->getProviderConfirmedAppointments($providerId);

            return response()->json([
                'data' => AppointmentResource::collection($appointments),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Unable to fetch appointments.',
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}
