<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class CustomAnapath
 * @package App
 * @OA\Schema(
 *     schema="CustomAnapathRequest",
 *     type="object",
 *     title="Costum Anapath Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="code", type="string")
 *     }
 * )
 */
class CustomAnapath extends Model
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
