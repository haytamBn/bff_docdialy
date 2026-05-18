<?php

namespace App\Http\Controllers;
use App\Models\Central\CareAct;
use App\Models\Central\CentralDoctor;
use App\Models\Central\City;
use App\Models\Central\Speciality;
use App\Services\TranslationService;

class TranslationController extends Controller
{
    protected $translationService;

    public function __construct(TranslationService $translationService)
    {
        $this->translationService = $translationService;
    }

    public function translateData(): string
    {
        $centralDoctors = CentralDoctor::all();
        foreach ($centralDoctors as $centralDoctor) {
            $centralDoctor->name_ar=$this->translationService->translate($centralDoctor->name);
            $centralDoctor->address_ar=$this->translationService->translate($centralDoctor->address);
            $centralDoctor->save();
        }
        $specialities=Speciality::all();
        foreach ($specialities as $speciality){
            $speciality->name_ar=$this->translationService->translate($speciality->name_en);
            $speciality->save();
        }
        return 'Data translation completed.';
    }

    public function translateCities(): string
    {
        /*$jsondata = file_get_contents("cities.json");
        $decoded = json_decode($jsondata, true);
        $citiesData = $decoded["cities"]["data"];
        //dd($citiesData);
        foreach ($citiesData as $data){
            $c=$data['names'];
            $ar=strtolower($c['en']);
            $city=City::where('name',pg_escape_string(utf8_encode($ar)))->first();
            if($city){
                error_log($c['ar']);
                $city->name_ar=$c['ar'];
                $city->save();
                error_log($c['fr'].' added ====> OK');
            }
        }*/
        $jsondata = file_get_contents("storage/cities_24.json");
        $citiesData = json_decode($jsondata, true);
        foreach ($citiesData as $data){
            $name = mb_strtolower($data['name'], 'UTF-8');
            $city=City::where('name',$name)->first();
            if($city){
                $city->name_ar=$data['name_ar'];
                $city->save();
            }
        }
        return 'Data translation completed.';
    }

    public function translateSpecialities(): string
    {
        $csvFile = fopen(storage_path('specialities.csv'), 'r');
        if (!$csvFile) {
            return 'Failed to open CSV file.';
        }
        fgetcsv($csvFile);

        while (($data = fgetcsv($csvFile, 0, ';')) !== false) {
            $name_fr = mb_strtolower($data[2], 'UTF-8');
            $specialities = Speciality::whereRaw('LOWER(name_fr) = ?', [$name_fr])->get();
            foreach ($specialities as $speciality) {
                $speciality->name_ar = $data[3];
                $speciality->name_en = $data[1];
                $speciality->save();
            }
        }

        fclose($csvFile);

        return 'Data translation completed.';
    }

    public function insertionCareAct(): string
    {
        $csvFile = fopen(storage_path('care_acts.csv'), 'r');
        if (!$csvFile) {
            return 'Failed to open CSV file.';
        }
        fgetcsv($csvFile);

        while (($data = fgetcsv($csvFile, 0, ';')) !== false) {
            $speciality_id = mb_strtolower($data[5], 'UTF-8');
            $speciality = Speciality::where('id', $speciality_id)->first();
            if ($speciality) {
                $care_act_exists = CareAct::whereRaw('LOWER(TRIM(name)) = ?', mb_strtolower(trim($data[1]), 'UTF-8'))->first();
                if (!$care_act_exists) {
                    $care_act = CareAct::firstOrCreate([
                        'name' => preg_replace('/\s+/', ' ', trim($data[1])),
                        'code' => $data[2],
                        'speciality_id' => $speciality->id,
                        'name_ar' => preg_replace('/\s+/', ' ', trim($data[6])),
                        'name_en' => preg_replace('/\s+/', ' ', trim($data[7])),
                    ]);

                }
            }
        }

        fclose($csvFile);

        return 'Data translation completed.';
    }
}