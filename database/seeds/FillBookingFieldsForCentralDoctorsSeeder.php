<?php

use App\Models\Central\CentralDoctor;
use App\User;
use Illuminate\Database\Seeder;

class FillBookingFieldsForCentralDoctorsSeeder extends Seeder
{
    public function run(): void
    {
        // php artisan tenants:seed --class=FillBookingFieldsForCentralDoctorsSeeder

        $tenant_id = tenant('id');
        $users = User::all();

        foreach ($users as $user) {
            $central_doctor = CentralDoctor::where('tenant_doctor_id', $user->id)
                ->where('tenant_id', $tenant_id)
                ->first();
            if ($central_doctor) {
                fillJsonFieldsCentralDoctor($central_doctor, $user->id);
            }
        }
    }
}
