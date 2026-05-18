<?php

namespace App\Observers;

use App\Booking;
use App\Models\Central\CentralDoctor;
use App\User;
use Illuminate\Support\Facades\Log;

class ConfigAndBookingObserver
{
    public function created(Booking $booking): void
    {
        $user = User::find($booking->doctor_id);
        $tenant_id = tenant('id');

        $central_doctor = CentralDoctor::query()
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $user->id)
            ->first();

        if (!$central_doctor || !$user || !$tenant_id) {
            return;
        }

        $slots = getFreeSlots($central_doctor);
        // $slots = fillBookingJsonFieldCentralDoctorWithoutConfigBooking($central_doctor, $user);

        $central_doctor->booking_json = $slots;

        $central_doctor->save();
        Log::info('ConfigAndBooking c method called.');
    }

    public function updated(Booking $booking): void
    {
        $user = User::find($booking->doctor_id);
        $tenant_id = tenant('id');

        $central_doctor = CentralDoctor::query()
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $user->id)
            ->first();

        if (!$central_doctor || !$user || !$tenant_id) {
            return;
        }

        $slots = getFreeSlots($central_doctor);
        // $slots = fillBookingJsonFieldCentralDoctorWithoutConfigBooking($central_doctor, $user);

        $central_doctor->booking_json = $slots;

        $central_doctor->save();
        Log::info('ConfigAndBooking u method called.');
    }

    public function deleted(Booking $booking): void
    {
        $user = User::find($booking->doctor_id);
        $tenant_id = tenant('id');

        $central_doctor = CentralDoctor::query()
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $user->id)
            ->first();

        if (!$central_doctor || !$user || !$tenant_id) {
            return;
        }

        $slots = getFreeSlots($central_doctor);
        // $slots = fillBookingJsonFieldCentralDoctorWithoutConfigBooking($central_doctor, $user);

        $central_doctor->booking_json = $slots;

        $central_doctor->save();
        Log::info('ConfigAndBooking d method called.');
    }
}
