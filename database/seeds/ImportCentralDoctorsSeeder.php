<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportCentralDoctorsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // php artisan db:seed --class=ImportCentralDoctorsSeeder

        $filePath = storage_path('datadoctors-csv.csv');
        $file = fopen($filePath, 'r');
        $rows = [];

        if ($file) {
            while (($data = fgetcsv($file, 0, ';')) !== false) {
                    $rows[] = $data;
            }
            fclose($file);
        }

        array_shift($rows);
        array_shift($rows);

        foreach ($rows as $row) {

            $name = trim(str_replace(['Dr ', 'Pr ', "\n", "\r"], '', $row[0]));
            $specialities = explode(',', trim(str_replace(["\n", "\r"], '', $row[1])));
            $city = trim(str_replace(["\n", "\r"], '', $row[2]));
            $address = trim(str_replace(["\n", "\r"], '', $row[3]));
            $phone = trim($row[4]);

            $central_doctor = \App\Models\Central\CentralDoctor::whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($name) . '%'])->first();

            if (!$central_doctor) {
                $central_city = \App\Models\Central\City::where([
                    [DB::raw('lower(name)'), 'like', '%' . strtolower($city) . '%'],
                ])->first();

                if (!$central_city) {
                    $central_city = \App\Models\Central\City::create([
                        'name' => strtolower($city),
                        'country_id' => 1,
                    ]);
                }

                $central_doctor = \App\Models\Central\CentralDoctor::create([
                    'name' => $name,
                    'phone' => $phone,
                    'address' => $address,
                    'city_id' => $central_city->id,
                    'is_office' => true,
                    'is_remote' => false,
                    'is_home' => false,
                ]);

                foreach ($specialities as $speciality) {
                    $central_speciality = \App\Models\Central\Speciality::where([
                        [DB::raw('lower(name_fr)'), 'like', '%' . strtolower(trim($speciality)) . '%'],
                    ])->first();

                    if (!$central_speciality) {
                        $central_speciality = \App\Models\Central\Speciality::create([
                            'name_fr' => trim($speciality),
                            'name_en' => trim($speciality),
                        ]);
                    }

                    \App\Models\Central\CentralDoctorSpecialitie::create([
                        'speciality_id' => $central_speciality->id,
                        'central_doctor_id' => $central_doctor->id,
                    ]);
                }
            }
        }
    }
}
