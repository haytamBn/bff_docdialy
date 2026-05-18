<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Ddr
 * @package App
 * @OA\Schema(
 *     schema="DdrRequest",
 *     type="object",
 *     title="Ddr Request",
 *     required={"patient_id"},
 *     properties={
 *         @OA\Property(property="patient_id", type="integer"),
 *         @OA\Property(property="ddr", type="integer"),
 *         @OA\Property(property="cycle", type="integer"),
 *         @OA\Property(property="dpr", type="integer"),
 *         @OA\Property(property="dpo", type="integer")
 *     }
 * )
 */
class Ddr extends Model
{
    protected $table = 'ddrs';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'patient_id',
        'ddr',
        'cycle',
        'dpr',
        'dpo',
        'comment'
    ];

}
