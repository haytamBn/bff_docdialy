<?php

use App\Models\Central\ObjectRequest;
use Illuminate\Database\Seeder;

class ObjectRequestTypeUpdateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $objectRequests = ObjectRequest::all();
        $items = [
            'I am a patient and would like to make an appointment with a doctor',
            'I am a healthcare specialist and would like more information about Docdialy Pro'
        ];

        foreach($objectRequests as $key => $objectRequest) {
            $objectRequest->update(['title_en' => $items[$key]]);
        }

    }
}
