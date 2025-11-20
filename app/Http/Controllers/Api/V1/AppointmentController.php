<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GetAvailableSlotsRequest;
use App\Http\Requests\ReserveAppointmentRequest;
use App\Http\Requests\ConfirmAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\TimeSlotResource;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;
use Exception;

class AppointmentController extends Controller
{
    public function __construct(
        private AppointmentService $appointmentService
    ) {}

    /**
     * Get available time slots for a provider on a given date.
     * GET /api/v1/appointments/available-slots?provider_id=1&date=2025-01-21
     *
     * Returns 15-minute interval slots that are not already booked.
     */
    public function availableSlots(GetAvailableSlotsRequest $request): JsonResponse
    {
        try {
            $data = $request->validatedQuery();
            $providerId = $data['provider_id'];
            $date = $data['date'];

            $slots = $this->appointmentService->getAvailableSlots($providerId, $date);

            return response()->json([
                'data' => TimeSlotResource::collection($slots),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Unable to fetch available slots.',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Reserve an appointment slot.
     * POST /api/v1/appointments/reserve
     *
     * Request body:
     * {
     *   "provider_id": 1,
     *   "client_id": 3,
     *   "start_time": "2025-01-21T09:00:00+00:00"
     * }
     */
    public function reserve(ReserveAppointmentRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            $appointment = $this->appointmentService->reserveAppointment(
                $data['provider_id'],
                $data['client_id'],
                $data['start_time']
            );

            return (new AppointmentResource($appointment))
                ->response()
                ->setStatusCode(201);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Unable to reserve appointment.',
                'error' => $e->getMessage(),
            ], 409);
        }
    }

    /**
     * Confirm a reserved appointment.
     * POST /api/v1/appointments/{id}/confirm
     *
     * Request body:
     * {
     *   "client_id": 3
     * }
     */
    public function confirm(int $id, ConfirmAppointmentRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            $appointment = $this->appointmentService->confirmAppointment($id, $data['client_id']);

            return (new AppointmentResource($appointment))
                ->response()
                ->setStatusCode(200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Unable to confirm appointment.',
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}
