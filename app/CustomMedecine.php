<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class CustomMedicine
 * @package App
 * @OA\Schema(
 *     schema="CustomMedicineRequest",
 *     type="object",
 *     title="Custom Medicine Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="dci", type="string"),
 *         @OA\Property(property="dosage", type="string"),
 *         @OA\Property(property="pg", type="string"),
 *         @OA\Property(property="unit", type="string")
 *     }
 * )
 */
class CustomMedecine extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'dci', 'dosage', 'pg', 'unit'
    ];
}
