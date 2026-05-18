<?php

use App\Models\Central\Offer;
use App\Models\Central\OfferPrice;
use App\Models\Central\Pack;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CabinetDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \Illuminate\Support\Facades\Auth::shouldUse('api');


        $date = new DateTime();
        $star = $date->getTimestamp();
        $end = $star + 2678400;


        $packs = [
            ['Pack de 500 patients', 'patients', 1, 500, 300],
            ['Pack de 1000 patients', 'patients', 1, 1000, 500]
        ];

        foreach ($packs as $pack) {

            Pack::create([
                'name' => $pack[0],
                'unit' => $pack[1],
                'pack_object_id' => $pack[2],
                'pack_limit' => $pack[3],
                'price' => $pack[4],
            ]);
        }


        $offers = [
            ['offre flex', 500, 120, 2, 20]
        ];

        foreach ($offers as $offer) {
            $o = Offer::create([
                'name' => $offer[0],
                'nbr_patients' => $offer[1],
                'nbr_minutes_teleconsultation' => $offer[2],
                'nbr_users' => $offer[3],
                'storage_size' => $offer[4],
            ]);
        }


        $offerPrices = [
            [250, 1],
            [230, 3],

        ];

        foreach ($offerPrices as $offerPrice) {
            $op = OfferPrice::create([
                'offer_id' => $o->id,
                'price' => $offerPrice[0],
                'duration' => $offerPrice[1],
            ]);
        }

        $tenantID = tenancy()->getTenant('id');


        $cabinet = \App\Models\Central\Cabinet::where('tenant_id', $tenantID)->first();

        if ($cabinet === null) {
            $cabinet = \App\Models\Central\Cabinet::create([
                'city_id' => 1,
                'name' => 'cabinetSeeder',
                'domain' => 'cabinetSeeder',
                'email' => 'cabinetSeeder@docdialy.com',
                'tenant_id' => $tenantID
            ]);
        }


        $subsciprtion = \App\Models\Central\Subscription::create([
            'offer_id' => $o->id,
            'cabinet_id' => $cabinet->id,
            'start_date' => $star,
            'end_date' => (2707722786 > $star + 240000) ? 2707722786 : $star + 240000,
            'price' => $op->price,
            'nbr_patients' => 100,
            'nbr_minutes_teleconsultation' => 0,
            'nbr_users' => 4,
            'storage_size' => 0,
            'isActive' => true
        ]);

        $users = factory('App\User', 2)->create();
        $appointment_types = [
            ['Consultation', '#8098EA', 1, 0, 0, 0, 0],
            ['Contrôle', '#7DECA8', 1, 0, 0, 0, 1],
            ['Réservation en ligne', '#CE6A6B', 1, 0, 0, 0, 0],
            ['Consultation à Domicile', '#6DDA2C', 1, 1, 1, 0, 0],
            ['Consultation au Cabinet', '#BE2CDA', 1, 1, 0, 0, 0],
            ['Téléconsultation', '#2C88DA', 1, 1, 0, 1, 0],
        ];

        $parents = [];
        $doctors = [];
        $dispatcher = \App\AppointmentType::getEventDispatcher();
        // Remove Dispatcher
        \App\AppointmentType::unsetEventDispatcher();
        foreach ($users as $user) {
            foreach ($appointment_types as $appointment_type) {
                $type = \App\AppointmentType::create([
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
                $doctors[] = [
                    'doctor_id' => $user->id,
                    'type_id' => $type->id,
                ];
            }
            $parents[] = $user->id;
            $user->assignRole(2);
        }

        \App\AppointmentType::setEventDispatcher($dispatcher);

        //create assistant
        $user = \App\User::create([
            'last_name' => 'Madame',
            'first_name' => 'Assistante',
            'gender' => 'female',
            'email' => 'assistante@docdialy.com',
            'password' => '123456',
        ]);

        $user->assignRole(4);

        foreach ($parents as $parent) {
            DB::table('user_parent')->insert(['user_id' => $user->id, 'parent_id' => $parent]);
        }
        $patients = factory('App\Patient', 100)->disableEvents()->create();

        foreach ($patients as $patient) {
            foreach ($doctors as $doctor) {


                $star_date = rand($star, $end);
                $end_date = $star_date + 1800;

                $appointment = \App\Appointment::create([
                    "doctor_id" => $doctor['doctor_id'],
                    "type_id" => $doctor['type_id'],
                    "patient_id" => $patient->id,
                    "start_date" => $star_date,
                    "end_date" => $end_date
                ]);
            }
        }
    }
}
