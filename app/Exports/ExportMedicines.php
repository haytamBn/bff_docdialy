<?php

namespace App\Exports;

use App\Models\Central\Medicine;
use Maatwebsite\Excel\Concerns\FromCollection;

class ExportMedicines implements FromCollection
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $medicines=Medicine::select('name','dci','dosage','pg','unit')->get();
        //return Medicine::all();
        return $medicines;
    }
}
