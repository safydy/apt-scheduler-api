<?php

namespace App\Console\Commands;

use App\Services\AppointmentService;
use Illuminate\Console\Command;

class ExpireReservationsCommand extends Command
{
    protected $signature = 'appointments:expire-reservations';
    protected $description = 'Mark expired reservations (older than 5 minutes) as expired';

    public function __construct(
        private AppointmentService $appointmentService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     * Can be run manually or scheduled to run every minute.
     */
    public function handle(): int
    {
        $this->info('🔍 Checking for expired reservations...');

        $count = $this->appointmentService->expireOldReservations();

        if ($count > 0) {
            $this->info("✅ Expired {$count} reservation(s).");
        } else {
            $this->info('✅ No expired reservations found.');
        }

        return self::SUCCESS;
    }
}
