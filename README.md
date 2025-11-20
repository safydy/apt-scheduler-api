## Setup Instructions
### .env
Remove the DB configuration to consider the in-memory data.
Then make sure to have `array` CACHE_DRIVER and SESSION_DRIVER:

```
BROADCAST_DRIVER=log
CACHE_DRIVER=array
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=array
SESSION_LIFETIME=120
```

### serve & seed
Just `php artisan serve` then `php artisan app:seed` to have some data to work with.

We can test loaded data with tinker
```
php artisan tinker

>>> App\Storage\InMemoryProviderStore::getInstance()->all();
>>> App\Storage\InMemoryClientStore::getInstance()->all();
>>> App\Storage\InMemoryAvailabilityStore::getInstance()->all();
>>> App\Storage\InMemoryAppointmentStore::getInstance()->all();
```

### Tests
```
# Run all unit tests
php artisan test --testsuite=Unit

# Run specific test
php artisan test --filter InMemoryProviderStoreTest

# Run with coverage (if you have Xdebug installed)
php artisan test --coverage

# Run in parallel (faster)
php artisan test --parallel
```

### Insuring the 5min expiration time is checked
I've added a laravel scheduler in `app/Console/Kernel.php` that runs every minute to check for expired appointments.
- For local development, you can run `php artisan schedule:work` in a separate terminal to have it running.
- For production, you should set up a cron job to run `php artisan schedule:run` every minute.
```
# Edit crontab
crontab -e

# Add this line (runs every minute)
* * * * * cd /path/to/your/project && php artisan schedule:run >> /dev/null 2>&1
```

## Notes about the implementations
I structured the application using Repository Pattern to abstract data access, making it trivial to swap in-memory storage for Eloquent later. All business logic lives in Service classes, keeping controllers thin and focused on HTTP concerns. I used Form Requests for validation, API Resources for consistent response formatting, and implemented comprehensive testing covering unit and feature scenarios.

### Status flow diagram
```
┌─────────────┐
│   Reserve   │  ← Client calls POST /appointments/reserve
│   Slot      │
└──────┬──────┘
       │
       │ Status: "reserved"
       │ reserved_at: now()
       │
       ├───────────────────────────────────┐
       │                                   │
       ▼                                   ▼
┌──────────────┐                  ┌────────────────┐
│   Confirm    │                  │  Wait 5+ min   │
│ Within 5 min │                  │  No confirm    │
└──────┬───────┘                  └────────┬───────┘
       │                                   │
       │ Status: "confirmed"               │ Status: "expired"
       │                                   │ (auto or manual)
       ▼                                   ▼
┌──────────────┐                  ┌────────────────┐
│  Slot Stays  │                  │  Slot Becomes  │
│   Booked     │                  │   Available    │
└──────────────┘                  └────────────────┘
```
