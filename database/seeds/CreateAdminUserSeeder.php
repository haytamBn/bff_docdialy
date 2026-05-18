<?php

use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Seeder;
use App\User;
use App\AppointmentType;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Str;


class CreateAdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \Illuminate\Support\Facades\Auth::shouldUse('api');

        $password = '123456';

        $email = 'admin@docdialy.com';
        $domains = 'cabinet.localhost';
        if (env('APP_ENV') != 'local') {
            $email = tenant('email');
            $domains = implode(", ", tenant()->domains);
            $password = Str::random(8);
        }

        $user = User::create([
            'last_name' => 'Admin',
            'first_name' => 'Super',
            'gender' => 'male',
            'email' => $email,
            'password' => $password,
        ]);

        $role = Role::create(['name' => 'ADMIN', 'isDoctor' => 1]);

        $permissions = Permission::pluck('id', 'id')->all();

        $role->syncPermissions($permissions);

        $user->assignRole([$role->id]);

        if (env('APP_ENV') != 'local') {
            $user->notify(
                new \App\Notifications\RegisteredNotification($email, $password, $domains)
            );
        }

        $appointment_types = [
            ['Consultation', '#8098EA', 1, 0, 0, 0, 0],
            ['Contrôle', '#7DECA8', 1, 0, 0, 0, 1],
            ['Réservation en ligne', '#CE6A6B', 1, 0, 0, 0, 0],
            ['Consultation à Domicile', '#6DDA2C', 1, 1, 1, 0, 0],
            ['Consultation au Cabinet', '#BE2CDA', 1, 1, 0, 0, 0],
            ['Téléconsultation', '#2C88DA', 1, 1, 0, 1, 0],
        ];

        $dispatcher = AppointmentType::getEventDispatcher();
        // Remove Dispatcher
        AppointmentType::unsetEventDispatcher();

        foreach ($appointment_types as $appointment_type) {
            AppointmentType::create([
                'name' => $appointment_type[0],
                'color' => $appointment_type[1],
                'isDefault' => $appointment_type[2],
                'bookOnline' => $appointment_type[3],
                'isAtHome' => $appointment_type[4],
                'isRemote' => $appointment_type[5],
                'isControle' => $appointment_type[6],
                'isActive' => false,
                'price' => 100,
                'duration' => 30,
                'doctor_id' => $user->id
            ]);
        }
        AppointmentType::setEventDispatcher($dispatcher);
    }
}
