<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Custom Care Act
 * @package App
 * @OA\Schema(
 *     schema="CustomCareActRequest",
 *     type="object",
 *     title="Costum Care Act Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="code", type="string")
 *     }
 * )
 */
class CustomCareAct extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name','code'
    ];
}
