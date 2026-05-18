<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class CustomBiology
 * @package App
 * @OA\Schema(
 *     schema="CustomBiologyRequest",
 *     type="object",
 *     title="Costum Biology Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="code", type="string")
 *     }
 * )
 */
class CustomBiology extends Model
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
