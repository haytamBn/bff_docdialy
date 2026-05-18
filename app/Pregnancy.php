<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Pregnancy
 * @package App
 * @OA\Schema(
 *     schema="PregnancyRequest",
 *     type="object",
 *     title="Pregnancy Request",
 *     required={"patient_id"},
 *     properties={
 *         @OA\Property(property="patient_id", type="integer"),
 *         @OA\Property(property="ddr", type="integer"),
 *         @OA\Property(property="ddg", type="integer"),
 *         @OA\Property(property="dpa", type="integer"),
 *         @OA\Property(property="dra", type="integer"),
 *         @OA\Property(property="children_nbr", type="integer"),
 *         @OA\Property(property="archive", type="boolean"),
 *         @OA\Property(property="boys", type="integer"),
 *         @OA\Property(property="girls", type="integer")
 *
 *     }
 * )
 */
class Pregnancy extends Model
{
    protected $table = 'pregnancies';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'patient_id',
        'ddr',
        'ddg',
        'dpa',
        'dra',
        'children_nbr',
        'archive',
        'genders'
    ];

    protected $casts = [
        'genders' => 'array'
    ];
}
