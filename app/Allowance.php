<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class Allowance
 * @package App
 * @OA\Schema(
 *     schema="AllowanceRequest",
 *     type="object",
 *     title="Allowance Request",
 *     required={"name","price"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="price", type="float"),
 *     }
 * )
 */
class Allowance extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'name',
        'price',
        'active',
    ];

    public function consultations(){
        return $this->belongsToMany(Consultation::class,'consultation_allowances','allowance_id','consultation_id');
    }
}
