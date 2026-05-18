<?php

use Carbon\Carbon;
use Illuminate\Database\Seeder;

class FillMedicalDocumentCategoryTableSeeder extends Seeder
{
    public function run(): void
    {
        // php artisan db:seed --class=FillMedicalDocumentCategoryTableSeeder

        DB::table('medical_document_categories')->truncate();

        $now = Carbon::now();
        DB::table('medical_document_categories')->insert([
            [
                'id' => 1,
                'key' => 'parapharmacy_medicines',
                'name_fr' => 'Pharmacie - Parapharmacie',
                'name_en' => 'Pharmacy - Drugstore',
                'name_ar' => 'صيدلية -  بارافارماسي',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 2,
                'key' => 'biologies',
                'name_fr' => 'Biologie',
                'name_en' => 'Biology',
                'name_ar' => 'البيولوجيا',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 3,
                'key' => 'exams',
                'name_fr' => 'Radiologie',
                'name_en' => 'Radiology',
                'name_ar' => 'الراديولوجيا',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 4,
                'key' => 'endoscopies',
                'name_fr' => 'Endoscopie',
                'name_en' => 'Endoscopy',
                'name_ar' => 'التنظير الباطني',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 5,
                'key' => 'explorations',
                'name_fr' => 'Exploration',
                'name_en' => 'Exploration',
                'name_ar' => 'الاستكشاف',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 6,
                'key' => 'anapaths',
                'name_fr' => 'Anapath',
                'name_en' => 'Anapath',
                'name_ar' => 'الأناباث',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 7,
                'key' => 'other',
                'name_fr' => 'Autre',
                'name_en' => 'Other',
                'name_ar' => 'آخر',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
