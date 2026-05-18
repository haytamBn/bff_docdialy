<?php

use Illuminate\Database\Seeder;
use App\Models\Central\ObjectRequest;

class ObjectRequestTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        ObjectRequest::insert([
            [
                "title" => "Je suis un professionnel de la santé et je souhaite plus d'informations sur Docdialy Pro",
                "created_at" => new DateTime()
            ],
            [
                "title" => "Je suis un patient et je souhaite prendre un RDV avec un médecin",
                "created_at" => new DateTime()
            ]
        ]);
    }
}
