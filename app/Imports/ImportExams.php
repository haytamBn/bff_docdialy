<?php

namespace App\Imports;

use App\Models\Central\Exam;
use Maatwebsite\Excel\Concerns\ToModel;

class ImportExams implements ToModel
{
    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        if (!isset($row[1])) {
            return null;
        }

        if ($row[0] == 'name') {
            return null;
        }
        $exam = Exam::where([
            ['name', $row[0]],
            ['code', $row[1]]
        ])->first();

        if ($exam) {
            return null;
        }
        return new Exam([
            'name' => $row[0],
            'code' => $row[1],
        ]);
    }
}
