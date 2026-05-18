<?php

use Illuminate\Database\Seeder;

class SpecialitiesCentraleTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        $objects=[
          array("name_fr" => "Cardiologie et maladies vasculaires", "name_en" => "Cardiology and vascular disease" ),
          array("name_fr" => "Chirurgie dentaire", "name_en" => "Dental surgery" ),
          array("name_fr" => "Chirurgie générale", "name_en" => "General surgery" ),
          array("name_fr" => "Chirurgie pédiatrique", "name_en" => "Pediatric surgery" ),
          array("name_fr" => "Dermatologie et vénéréologie", "name_en" => "Dermatology and venereology" ),
          array("name_fr" => "Électroradiologie", "name_en" => "Electroradiology" ),
          array("name_fr" => "Endocrinologie et métabolismes", "name_en" => "Endocrinology and metabolisms" ),
          array("name_fr" => "Gynécologie obstétrique", "name_en" => "Obstetric gynecology" ),
          array("name_fr" => "Médecine d'urgence", "name_en" => "Emergency medicine" ),
          array("name_fr" => "Médecine du sport", "name_en" => "Sports medicine" ),
          array("name_fr" => "Médecine esthétique", "name_en" => "Cosmetic surgery" ),
          array("name_fr" => "Médecine générale", "name_en" => "General medicine" ),
          array("name_fr" => "Médecine interne", "name_en" => "Internal medicine" ),
          array("name_fr" => "Néphrologie", "name_en" => "Nephrology" ),
          array("name_fr" => "Neurochirurgie", "name_en" => "Neurosurgery" ),
          array("name_fr" => "Neurologie", "name_en" => "Neurology" ),
          array("name_fr" => "Oncologie", "name_en" => "Oncology" ),
          array("name_fr" => "Ophtalmologie", "name_en" => "Ophthalmology" ),
          array("name_fr" => "ORL", "name_en" => "Otolaryngologist" ),
          array("name_fr" => "Orthopédie dento faciale", "name_en" => "Dentofacial orthopedics" ),
          array("name_fr" => "Orthopédie traumatologie", "name_en" => "Orthopedics traumatology" ),
          array("name_fr" => "Parodontie", "name_en" => "Periodontics" ),
          array("name_fr" => "Pédiatrie", "name_en" => "Pediatrics" ),
          array("name_fr" => "Pneumologie", "name_en" => "Pulmonology" ),
          array("name_fr" => "Psychiatrie", "name_en" => "Psychiatry" ),
          array("name_fr" => "Réadaptation fonctionnelle", "name_en" => "Functional rehabilitation" ),
          array("name_fr" => "Rhumatologie", "name_en" => "Rheumatology" ),
          array("name_fr" => "Stomatologie", "name_en" => "Dentistry" ),
          array("name_fr" => "Urologie", "name_en" => "Urology" ),
          array("name_fr" => "Vétérinaire", "name_en" => "Veterinary" )
        ];


        foreach ($objects as $object) {
            \App\Models\Central\Speciality::create(['name_en' => $object["name_en"],'name_fr' => $object["name_fr"]]);
        }
    }
}
