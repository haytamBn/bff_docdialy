<?php

use App\Booking;
use App\ConfigBooking;
use App\Models\Central\CentralDoctor;
use App\User;
use Illuminate\Database\Seeder;

class TmpFixFillBookingFieldsForCentralDoctorsWithoutConfigBookingSeeder extends Seeder
{
    public function run(): void
    {
        // php artisan tenants:seed --class=TmpFixFillBookingFieldsForCentralDoctorsWithoutConfigBookingSeeder

        $tenant_id = tenant('id');
        $users = User::all();

        foreach ($users as $user) {
            $central_doctor = CentralDoctor::where('tenant_doctor_id', $user->id)
                ->where('tenant_id', $tenant_id)
                ->first();

            $config_booking = ConfigBooking::whereHas('booking', function ($query) use ($user) {
                $query->where('doctor_id', $user->id);
            })->exists();

            $booking = Booking::where('doctor_id', $user->id)->exists();

            if ($central_doctor && $booking && !$config_booking) {
                $this->command->info('booking json filled for : ' . $central_doctor->id);
                $slots = fillBookingJsonFieldCentralDoctorWithoutConfigBooking($central_doctor, $user);
                $central_doctor->booking_json = $slots ?? null;
                $central_doctor->save();
            }
        }
    }
}
