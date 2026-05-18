<?php

use Illuminate\Database\Seeder;

class CreateOnlineAppointmentTypeToExistingUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // php artisan tenants:seed --class=CreateOnlineAppointmentTypeToExistingUsersSeeder

        $appointment_types_array = [
            ['Booking Consultation', '#BE2CDA', 1, 1, 0, 0, 0],
            ['Booking Teleconsultation', '#2C88DA', 1, 1, 0, 1, 0],
            ['Booking A domicile', '#6DDA2C', 1, 1, 1, 0, 0],
        ];

        $users = \App\User::all();

        foreach ($users as $user) {
            if ($user->isDoctor) {
                $appointment_types = \App\AppointmentType::where('doctor_id', $user->id)->where('bookOnline', true)->get();
                if ($appointment_types) {
                    $appointment_types->each->delete();
                }

                $data = array_map(function ($appointment_types_array) use ($user) {
                    return [
                        'name' => $appointment_types_array[0],
                        'color' => $appointment_types_array[1],
                        'isDefault' => $appointment_types_array[2],
                        'bookOnline' => $appointment_types_array[3],
                        'isAtHome' => $appointment_types_array[4],
                        'isRemote' => $appointment_types_array[5],
                        'isControle' => $appointment_types_array[6],
                        'isActive' => false,
                        'price' => 100,
                        'duration' => 30,
                        'doctor_id' => $user->id,
                        'created_at' => \Carbon\Carbon::now(),
                        'updated_at' => \Carbon\Carbon::now(),
                    ];
                }, $appointment_types_array);

                \App\AppointmentType::insert($data);
            }
        }
    }
}
