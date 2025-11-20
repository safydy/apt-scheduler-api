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
