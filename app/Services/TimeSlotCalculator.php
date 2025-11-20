<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonPeriod;

class TimeSlotCalculator
{
    private const SLOT_DURATION_MINUTES = 15;

    /**
     * Calculate all available 15-minute slots given availability blocks and existing appointments.
     *
     * This method:
     * 1. Breaks availability blocks into 15-minute intervals
     * 2. Filters out slots that are already booked (reserved or confirmed)
     *
     * @param array $availabilities Array of availability records with date, start_time, end_time
     * (we assume they don't span accross 02 days)
     * @param array $appointments Array of appointment records with start_time
     * @param string $date Date in Y-m-d format
     * @return array Array of available slot start times in ISO8601 format
     */
    public function calculateAvailableSlots(
        array $availabilities,
        array $appointments,
        string $date
    ): array {
        $allSlots = $this->generateSlotsFromAvailability($availabilities, $date);
        $bookedSlots = $this->extractBookedSlots($appointments);

        // Remove slots that overlap with any booked appointment
        $availableSlots = array_filter($allSlots, function($slot) use ($bookedSlots) {
            return !in_array($slot, $bookedSlots);
        });

        return array_values($availableSlots); // Re-index array
    }

    /**
     * Generate all 15-minute slots from availability blocks.
     *
     * Example: If availability is 09:00-10:00, this generates:
     * - 09:00, 09:15, 09:30, 09:45 (4 slots total)
     */
    private function generateSlotsFromAvailability(array $availabilities, string $date): array
    {
        $slots = [];

        foreach ($availabilities as $availability) {
            $start = Carbon::parse("{$date} {$availability['start_time']}");
            $end = Carbon::parse("{$date} {$availability['end_time']}");

            // Create 15-minute interval periods
            // We subtract 15 minutes from end to avoid creating a slot at the exact end time
            $period = CarbonPeriod::create(
                $start,
                self::SLOT_DURATION_MINUTES . ' minutes',
                $end->copy()->subMinutes(self::SLOT_DURATION_MINUTES)
            );

            foreach ($period as $slotStart) {
                $slots[] = $slotStart->toIso8601String();
            }
        }

        return $slots;
    }

    /**
     * Extract all booked slot start times from appointments.
     */
    private function extractBookedSlots(array $appointments): array
    {
        return array_map(function($appointment) {
            return Carbon::parse($appointment['start_time'])->toIso8601String();
        }, $appointments);
    }
}
