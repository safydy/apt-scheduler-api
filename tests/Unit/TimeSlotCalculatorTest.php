<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\TimeSlotCalculator;
use Carbon\Carbon;

class TimeSlotCalculatorTest extends TestCase
{
    private TimeSlotCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new TimeSlotCalculator();
    }

    public function test_slot_times_are_correct_intervals(): void
    {
        $date = '2025-01-21';

        $availabilities = [
            [
                'date' => $date,
                'start_time' => '09:00',
                'end_time' => '10:00',
            ],
        ];

        $slots = $this->calculator->calculateAvailableSlots($availabilities, [], $date);

        $times = array_map(fn($slot) => Carbon::parse($slot)->format('H:i'), $slots);

        $this->assertEquals(['09:00', '09:15', '09:30', '09:45'], $times);
    }

    public function test_calculates_correct_number_of_slots_for_three_hours(): void
    {
        $date = '2025-01-21';

        $availabilities = [
            [
                'date' => $date,
                'start_time' => '09:00',
                'end_time' => '12:00', // 3 hours = 12 slots
            ],
        ];

        $slots = $this->calculator->calculateAvailableSlots($availabilities, [], $date);

        $this->assertCount(12, $slots);
    }

    public function test_calculates_slots_for_multiple_availability_blocks(): void
    {
        $date = '2025-01-21';

        $availabilities = [
            [
                'date' => $date,
                'start_time' => '09:00',
                'end_time' => '10:00', // 4 slots
            ],
            [
                'date' => $date,
                'start_time' => '13:00',
                'end_time' => '14:00', // 4 slots
            ],
        ];

        $slots = $this->calculator->calculateAvailableSlots($availabilities, [], $date);

        $this->assertCount(8, $slots);
    }

    public function test_excludes_booked_slots(): void
    {
        $date = '2025-01-21';

        $availabilities = [
            [
                'date' => $date,
                'start_time' => '09:00',
                'end_time' => '10:00', // 4 slots normally
            ],
        ];

        $appointments = [
            [
                'start_time' => '2025-01-21T09:15:00+00:00', // Book the 09:15 slot
            ],
        ];

        $slots = $this->calculator->calculateAvailableSlots($availabilities, $appointments, $date);

        // Should have 3 slots now (09:00, 09:30, 09:45)
        $this->assertCount(3, $slots);

        $times = array_map(fn($slot) => Carbon::parse($slot)->format('H:i'), $slots);
        $this->assertNotContains('09:15', $times);
    }

    public function test_excludes_multiple_booked_slots(): void
    {
        $date = '2025-01-21';

        $availabilities = [
            [
                'date' => $date,
                'start_time' => '09:00',
                'end_time' => '10:00', // 4 slots
            ],
        ];

        $appointments = [
            ['start_time' => '2025-01-21T09:00:00+00:00'],
            ['start_time' => '2025-01-21T09:30:00+00:00'],
        ];

        $slots = $this->calculator->calculateAvailableSlots($availabilities, $appointments, $date);

        // Should have 2 slots now (09:15, 09:45)
        $this->assertCount(2, $slots);

        $times = array_map(fn($slot) => Carbon::parse($slot)->format('H:i'), $slots);
        $this->assertEquals(['09:15', '09:45'], $times);
    }

    public function test_returns_empty_array_when_no_availability(): void
    {
        $slots = $this->calculator->calculateAvailableSlots([], [], '2025-01-21');

        $this->assertIsArray($slots);
        $this->assertCount(0, $slots);
    }

    public function test_returns_empty_array_when_all_slots_booked(): void
    {
        $date = '2025-01-21';

        $availabilities = [
            [
                'date' => $date,
                'start_time' => '09:00',
                'end_time' => '10:00', // 4 slots
            ],
        ];

        $appointments = [
            ['start_time' => '2025-01-21T09:00:00+00:00'],
            ['start_time' => '2025-01-21T09:15:00+00:00'],
            ['start_time' => '2025-01-21T09:30:00+00:00'],
            ['start_time' => '2025-01-21T09:45:00+00:00'],
        ];

        $slots = $this->calculator->calculateAvailableSlots($availabilities, $appointments, $date);

        $this->assertCount(0, $slots);
    }

    public function test_handles_non_standard_time_blocks(): void
    {
        $date = '2025-01-21';

        // 45 minutes = 3 slots (14:00, 14:15, 14:30)
        $availabilities = [
            [
                'date' => $date,
                'start_time' => '14:00',
                'end_time' => '14:45',
            ],
        ];

        $slots = $this->calculator->calculateAvailableSlots($availabilities, [], $date);

        $this->assertCount(3, $slots);

        $times = array_map(fn($slot) => Carbon::parse($slot)->format('H:i'), $slots);
        $this->assertEquals(['14:00', '14:15', '14:30'], $times);
    }
}
