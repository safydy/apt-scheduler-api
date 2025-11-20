<?php

namespace App\Services;

use App\Repositories\AppointmentRepositoryInterface;
use App\Repositories\AvailabilityRepositoryInterface;
use App\Storage\InMemoryProviderStore;
use App\Storage\InMemoryClientStore;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

class AppointmentService
{
    public function __construct(
        private AppointmentRepositoryInterface $appointmentRepo,
        private AvailabilityRepositoryInterface $availabilityRepo,
        private TimeSlotCalculator $slotCalculator
    ) {}

    /**
     * Get available time slots for a provider on a specific date.
     * Combines availability blocks and subtracts booked appointments to show 15-min intervals.
     */
    public function getAvailableSlots(int $providerId, string $date): array
    {
        // Verify provider exists
        $provider = InMemoryProviderStore::getInstance()->find($providerId);
        if (!$provider) {
            throw new Exception('Provider not found.');
        }

        $availabilities = $this->availabilityRepo->getByProviderAndDate($providerId, $date);
        $appointments = $this->appointmentRepo->getByProviderAndDate($providerId, $date);

        $slots = $this->slotCalculator->calculateAvailableSlots($availabilities, $appointments, $date);

        return $slots;
    }

    /**
     * Reserve an appointment slot.
     * Creates a reservation in "reserved" state with 5-minute expiration window.
     */
    public function reserveAppointment(int $providerId, int $clientId, string $startTime): array
    {
        // Verify provider exists
        $provider = InMemoryProviderStore::getInstance()->find($providerId);
        if (!$provider) {
            throw new Exception('Provider not found.');
        }

        // Verify client exists
        $client = InMemoryClientStore::getInstance()->find($clientId);
        if (!$client) {
            throw new Exception('Client not found.');
        }

        $start = Carbon::parse($startTime);
        $end = $start->clone()->addMinutes(15);

        // Check if the slot is still available (prevent double-booking)
        $date = $start->toDateString();
        $existingAppointments = $this->appointmentRepo->getByProviderAndDate($providerId, $date);

        foreach ($existingAppointments as $apt) {
            if (Carbon::parse($apt['start_time'])->equalTo($start)) {
                throw new Exception('This time slot is no longer available.');
            }
        }

        // Verify slot is within provider's availability
        $availabilities = $this->availabilityRepo->getByProviderAndDate($providerId, $date);
        $allSlots = $this->slotCalculator->calculateAvailableSlots($availabilities, $existingAppointments, $date);

        if (!in_array($start->toIso8601String(), $allSlots)) {
            throw new Exception('This time slot is not available.');
        }

        $appointment = $this->appointmentRepo->create([
            'provider_id' => $providerId,
            'client_id' => $clientId,
            'start_time' => $start->toIso8601String(),
            'end_time' => $end->toIso8601String(),
            'status' => 'reserved',
            'reserved_at' => now()->toIso8601String(),
        ]);

        Log::info('appointment.reserved', [
            'appointment_id' => $appointment['id'],
            'provider_id' => $providerId,
            'client_id' => $clientId,
            'start_time' => $startTime,
        ]);

        return $appointment;
    }

    /**
     * Confirm a reserved appointment.
     * Must be called within 5 minutes of reservation or it expires.
     */
    public function confirmAppointment(int $appointmentId, int $clientId): array
    {
        $appointment = $this->appointmentRepo->find($appointmentId);

        if (!$appointment) {
            throw new Exception('Appointment not found.');
        }

        if ($appointment['client_id'] !== $clientId) {
            throw new Exception('You are not authorized to confirm this appointment.');
        }

        if ($appointment['status'] !== 'reserved') {
            throw new Exception('This appointment is not in a reserved state.');
        }

        // Check if expired (more than 5 minutes since reserved_at)
        $reservedAt = Carbon::parse($appointment['reserved_at']);
        if ($reservedAt->addMinutes(5)->isPast()) {
            // Mark as expired
            $this->appointmentRepo->update($appointmentId, ['status' => 'expired']);
            throw new Exception('This reservation has expired.');
        }

        $confirmed = $this->appointmentRepo->update($appointmentId, ['status' => 'confirmed']);

        Log::info('appointment.confirmed', [
            'appointment_id' => $confirmed['id'],
            'client_id' => $clientId,
        ]);

        return $confirmed;
    }

    /**
     * Get all confirmed appointments for a provider.
     */
    public function getProviderConfirmedAppointments(int $providerId): array
    {
        // Verify provider exists
        $provider = InMemoryProviderStore::getInstance()->find($providerId);
        if (!$provider) {
            throw new Exception('Provider not found.');
        }

        return $this->appointmentRepo->getConfirmedByProvider($providerId);
    }

    /**
     * Expire old reservations (called by scheduled command or manually).
     */
    public function expireOldReservations(): int
    {
        $expired = $this->appointmentRepo->getExpiredReservations();

        $count = 0;
        foreach ($expired as $appointment) {
            $this->appointmentRepo->update($appointment['id'], ['status' => 'expired']);
            $count++;
        }

        if ($count > 0) {
            Log::info('appointments.expired', ['count' => $count]);
        }

        return $count;
    }
}
