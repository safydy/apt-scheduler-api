<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\AvailabilityRepositoryInterface;
use App\Repositories\InMemoryAvailabilityRepository;
use App\Repositories\AppointmentRepositoryInterface;
use App\Repositories\InMemoryAppointmentRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register repository bindings for Dependency Injection.
     * Using in-memory implementations to avoid database dependencies.
     */
    public function register(): void
    {
        $this->app->singleton(
            AvailabilityRepositoryInterface::class,
            InMemoryAvailabilityRepository::class
        );

        $this->app->singleton(
            AppointmentRepositoryInterface::class,
            InMemoryAppointmentRepository::class
        );
    }
}
