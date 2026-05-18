<?php

namespace App\Imports;

use App\Models\Central\Organisation;
use Maatwebsite\Excel\Concerns\ToModel;

class ImportOrganisations implements ToModel
{
    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        if ($row[0] == 'name') {
            return null;
        }
        $org = Organisation::where([
            ['name', $row[0]],
            ['country_id', $row[2]]
        ])->first();

        if ($org) return null;

        return new Organisation([
            'name' => $row[0],
            'description' => isset($row[1]) ? $row[1] : null,
            'country_id' => isset($row[2]) ? $row[2] : null,
        ]);
    }
}
