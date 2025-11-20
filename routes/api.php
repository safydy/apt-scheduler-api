<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\ProviderAvailabilityController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\ProviderAppointmentController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
| API versioning: /api/v1/...
| All routes return JSON responses with consistent structure.
*/

Route::prefix('v1')->name('api.v1.')->group(function () {

    // Provider Availability Management
    Route::post('/providers/availability', [ProviderAvailabilityController::class, 'store'])
        ->name('providers.availability.store');

    // Client Appointment Booking
    Route::get('/appointments/available-slots', [AppointmentController::class, 'availableSlots'])
        ->name('appointments.available-slots');

    Route::post('/appointments/reserve', [AppointmentController::class, 'reserve'])
        ->name('appointments.reserve');

    // ### Why `POST /appointments/{id}/confirm` instead of `PATCH /appointments/{id}`?
    // I chose to use `POST` to an action sub-resource (`/confirm`) rather than `PATCH` for the following reasons:
    // 1. **Business Action vs. Simple Update**: Confirming an appointment is a significant business action with side effects (logging, potential notifications), not just a field update.
    // 2. **Business Rules Enforcement**: The confirm action includes complex validation:
    //   - 5-minute expiration check
    //   - Client authorization
    //   - State transition rules
    // 3. **Explicit Intent**: The endpoint clearly communicates what it does - confirmation is an explicit action, not just setting a status field.
    // 4. **Industry Pattern**: Major REST APIs (GitHub, Stripe, Twilio) use `POST` to sub-resources for actions like "merge", "cancel", "capture", "refund".
    // 5. **Idempotency Consideration**: While confirmation could be idempotent, the 5-minute window and state checks make it more action-oriented.
    Route::post('/appointments/{id}/confirm', [AppointmentController::class, 'confirm'])
        ->name('appointments.confirm');

    // Provider Appointments View
    Route::get('/providers/{providerId}/appointments', [ProviderAppointmentController::class, 'index'])
        ->name('providers.appointments.index');
});
