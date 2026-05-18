<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class Nomenclature
 * @package App
 * @OA\Schema(
 *     schema="NomenclatureRequest",
 *     type="object",
 *     title="Nomenclature Request",
 *     required={"algorithm"},
 *     properties={
 *         @OA\Property(property="algorithm", type="string", enum={"timestamping","numeric","alphanumeric"}),
 *         @OA\Property(property="initial_counter", type="integer"),
 *         @OA\Property(property="number_of_digits", type="integer"),
 *         @OA\Property(property="root", type="string")
 *     }
 * )
 */
class Nomenclature extends Model
{
    use SoftDeletes;

    protected $fillable =[
        'algorithm' , 'initial_counter' ,'number_of_digits', 'root'
    ];
}
