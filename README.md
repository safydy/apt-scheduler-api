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
```
