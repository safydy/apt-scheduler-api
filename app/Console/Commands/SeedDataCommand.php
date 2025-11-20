<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Storage\InMemoryProviderStore;
use App\Storage\InMemoryClientStore;
use App\Storage\InMemoryAvailabilityStore;
use Carbon\Carbon;

class SeedDataCommand extends Command
{
    protected $signature = 'app:seed';
    protected $description = 'Seed in-memory data stores with sample data';

    public function handle(): int
    {
        $this->info('🌱 Seeding in-memory data...');

        $providerStore = InMemoryProviderStore::getInstance();
        $clientStore = InMemoryClientStore::getInstance();
        $availabilityStore = InMemoryAvailabilityStore::getInstance();

        // Clear existing data
        $providerStore->clear();
        $clientStore->clear();
        $availabilityStore->clear();

        // Create 3 providers (2 doctors, 1 consultant)
        $doctor1 = $providerStore->create([
            'name' => 'Dr. Sarah Johnson',
            'email' => 'dr.johnson@clinic.com',
            'type' => 'doctor',
        ]);

        $doctor2 = $providerStore->create([
            'name' => 'Dr. Michael Chen',
            'email' => 'dr.chen@clinic.com',
            'type' => 'doctor',
        ]);

        $consultant = $providerStore->create([
            'name' => 'Jane Smith',
            'email' => 'jane.smith@consulting.com',
            'type' => 'consultant',
        ]);

        // Create 10 clients
        $clientNames = [
            'John Doe', 'Alice Williams', 'Bob Brown', 'Emma Davis',
            'Michael Wilson', 'Sophia Martinez', 'James Anderson', 'Olivia Taylor',
            'William Thomas', 'Isabella Garcia'
        ];

        foreach ($clientNames as $name) {
            $email = strtolower(str_replace(' ', '.', $name)) . '@example.com';
            $clientStore->create([
                'name' => $name,
                'email' => $email,
            ]);
        }

        // Get dates for tomorrow and next week
        $tomorrow = Carbon::now()->addDay()->toDateString();
        $nextWeek = Carbon::now()->addWeek()->toDateString();

        // Create availabilities for tomorrow
        $availabilityStore->create([
            'provider_id' => $doctor1['id'],
            'date' => $tomorrow,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $availabilityStore->create([
            'provider_id' => $doctor1['id'],
            'date' => $tomorrow,
            'start_time' => '13:00',
            'end_time' => '17:00',
        ]);

        $availabilityStore->create([
            'provider_id' => $doctor2['id'],
            'date' => $tomorrow,
            'start_time' => '14:00',
            'end_time' => '18:00',
        ]);

        $availabilityStore->create([
            'provider_id' => $consultant['id'],
            'date' => $tomorrow,
            'start_time' => '08:00',
            'end_time' => '11:00',
        ]);

        // Create availabilities for next week
        $availabilityStore->create([
            'provider_id' => $doctor1['id'],
            'date' => $nextWeek,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $availabilityStore->create([
            'provider_id' => $doctor1['id'],
            'date' => $nextWeek,
            'start_time' => '13:00',
            'end_time' => '16:00',
        ]);

        $availabilityStore->create([
            'provider_id' => $doctor2['id'],
            'date' => $nextWeek,
            'start_time' => '09:00',
            'end_time' => '12:30',
        ]);

        $availabilityStore->create([
            'provider_id' => $consultant['id'],
            'date' => $nextWeek,
            'start_time' => '13:00',
            'end_time' => '17:00',
        ]);

        $this->info('✅ Seeds ready: providers, clients, availabilities (tomorrow, next week)');
        $this->info('Check with tinker for more details (see readme).');


        return self::SUCCESS;
    }
}
