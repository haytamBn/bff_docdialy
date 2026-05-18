<?php

use Illuminate\Database\Seeder;

class PrescriptionsToConsultationPrescriptionsMigrationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $prescriptions = \App\Prescription::all();

        if ($prescriptions->count() > 0) {
            foreach ($prescriptions as $prescription) {
                // $isNull = false;
                if ($prescription->exams) {
                    \App\ConsultationPrescription::create([
                        'content' => $prescription->exams_html ,
                        'consultation_id' => $prescription->consultation_id,
                        'category' => "exams",
                        'prescription_items' => $prescription->exams,
                        'created_at' => $prescription->created_at,
                        'updated_at' => $prescription->updated_at,
                    ]);
                    // $isNull = true;
                }
                if ($prescription->medicines) {
                    \App\ConsultationPrescription::create([
                        'content' => $prescription->medicines_html ,
                        'consultation_id' => $prescription->consultation_id,
                        'category' => "medicines",
                        'prescription_items' => $prescription->medicines,
                        'created_at' => $prescription->created_at,
                        'updated_at' => $prescription->updated_at,
                    ]);
                    // $isNull = true;
                }
                if ($prescription->biologies) {
                    \App\ConsultationPrescription::create([
                        'content' => $prescription->biologies_html ,
                        'consultation_id' => $prescription->consultation_id,
                        'category' => "biologies",
                        'prescription_items' => $prescription->biologies,
                        'created_at' => $prescription->created_at,
                        'updated_at' => $prescription->updated_at,
                    ]);
                    // $isNull = true;
                }
                if ($prescription->anapaths) {
                    \App\ConsultationPrescription::create([
                        'content' => $prescription->anapaths_html ,
                        'consultation_id' => $prescription->consultation_id,
                        'category' => "anapaths",
                        'prescription_items' => $prescription->anapaths,
                        'created_at' => $prescription->created_at,
                        'updated_at' => $prescription->updated_at,
                    ]);
                    // $isNull = true;
                }
                if ($prescription->endoscopies) {
                    \App\ConsultationPrescription::create([
                        'content' => $prescription->endoscopies_html ,
                        'consultation_id' => $prescription->consultation_id,
                        'category' => "endoscopies",
                        'prescription_items' => $prescription->endoscopies,
                        'created_at' => $prescription->created_at,
                        'updated_at' => $prescription->updated_at,
                    ]);
                    // $isNull = true;
                }
                if ($prescription->other_exams) {
                    \App\ConsultationPrescription::create([
                        'content' => $prescription->other_exams_html ,
                        'consultation_id' => $prescription->consultation_id,
                        'category' => "explorations",
                        'prescription_items' => $prescription->other_exams,
                        'created_at' => $prescription->created_at,
                        'updated_at' => $prescription->updated_at,
                    ]);
                    // $isNull = true;
                }
//                if (!$isNull) {
//                    \App\ConsultationPrescription::create([
//                        'consultation_id' => $prescription->consultation_id,
//                        'category' => "other",
//                        'created_at' => $prescription->created_at,
//                        'updated_at' => $prescription->updated_at,
//                    ]);
//                }
            }

        }
    }
}
