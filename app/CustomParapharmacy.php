<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class CustomParapharmacy
 * @package App
 * @OA\Schema(
 *     schema="CustomParapharmacyRequest",
 *     type="object",
 *     title="Custom Parapharmacy Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="code", type="string")
 *     }
 * )
 */
class CustomParapharmacy extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'code'
    ];
}
