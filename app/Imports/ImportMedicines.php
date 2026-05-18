<?php

namespace App\Imports;

use App\Models\Central\Medicine;
use Maatwebsite\Excel\Concerns\ToModel;

class ImportMedicines implements ToModel
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        if (!isset($row[0])) {
            return null;
        }

        if ($row[0]=='name') {
            return null;
        }
        $medicine=Medicine::where([
            ['name' , $row[0]],
            ['dci' , $row[1]],
            ['dosage' , $row[2]],
            'unit' => $row[3],
        ])->first();
        if(!$medicine){
            return new Medicine([
                'name' => $row[0],
                'dci' => $row[1],
                'dosage' => $row[2],
                'unit' => $row[3],
            ]);
        }

    }
}
