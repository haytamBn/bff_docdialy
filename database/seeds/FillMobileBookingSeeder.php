<?php

use App\Models\Central\CentralDoctor;
use App\User;
use Illuminate\Database\Seeder;

class FillMobileBookingSeeder extends Seeder
{
    public function run(): void
    {
        // php artisan tenants:seed --class=FillMobileBookingSeeder

        $tenant_id = tenant('id');
        $users = User::all();

        foreach ($users as $user) {
            $user->booking_mobile = $user->mobile ?? null;
            $user->save();
            $central_doctor = CentralDoctor::where('tenant_doctor_id', $user->id)
                ->where('tenant_id', $tenant_id)
                ->first();
            if ($central_doctor) {
                $central_doctor->phone = $user->mobile ?? null;
                $central_doctor->save();
            }
        }
    }
}
