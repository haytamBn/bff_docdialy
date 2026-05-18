<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GenerateSlugSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $lang = "fr";
        $listDoctors = [];
        \App\Models\Central\CentralDoctor::chunk(1000, function ($central_doctors) {
            $central_doctors->map(function ($central_doctor) {
                $central_doctor->slug = $this->doctorSlug($central_doctor, "fr");
                $central_doctor->slug_ar = $this->doctorSlug($central_doctor, "ar");
                $central_doctor->slug_en = $this->doctorSlug($central_doctor, "en");
                $central_doctor->save();
            });
        });
        /*$doctors= \App\Models\Central\CentralDoctor::all();
        foreach ($doctors as $doctor) {
            $doctor->slug = $this->doctorSlug($doctor, "fr");
            $doctor->slug_ar = $this->doctorSlug($doctor, "ar");
            $doctor->slug_en = $this->doctorSlug($doctor, "en");
            $doctor->save();


        }*/
    }


    function doctorSlug($doctor, $lang)
    {
        $slug = $doctor->id;
        $prefixes = [
            'doctor' => 'dr-',
            'professor' => 'pr-',
        ];

        $prefix = $prefixes[$doctor->professional_status ?? ''] ?? '';
        $slug = $slug . "/" . $prefix . (($lang === 'ar' && $doctor->name_ar) ? Str::slug($doctor->name_ar, '-') : Str::slug($doctor->name, '-'));
        return $slug;
    }
}
