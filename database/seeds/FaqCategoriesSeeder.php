<?php

use Illuminate\Database\Seeder;

class FaqCategoriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \App\Models\Central\FaqCategorie::insert([
            [
                "title" => "Mon compte Docdialy",
                "title_en" => "My Docdialy account",
                "title_ar" => "حسابي على Docdialy",
                "title_dr" => "الحساب ديالي فـ Docdialy",
                "svg_name" => "mon-compte-docdialy",
                "created_at" => new DateTime()
            ],
            [
                "title" => "Prise de rendez-vous",
                "title_en" => "Appointment booking",
                "title_ar" => "حجز المواعيد",
                "title_dr" => "حجز المواعيد",
                'svg_name' => "prise-de-rendez-vous",
                "created_at" => new DateTime()
            ],
            [
                "title" => "Informations sur les médecins",
                "title_en" => "Information about doctors",
                "title_ar" => "معلومات عن الأطباء",
                "title_dr" => "معلومات على الأطباء",
                "svg_name" => "informations-medecins",
                "created_at" => new DateTime()
            ],
            [
                "title" => "Confidentialité et sécurité de mes données",
                "title_en" => "Privacy and security of my data",
                "title_ar" => "سرية وأمان بياناتي",
                "title_dr" => "السرية و الأمان ديال البيانات ديالي",
                'svg_name' => "confidentialite-securite-donnees",
                "created_at" => new DateTime()
            ],
        ]);
    }
}
