<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class CustomEndoscopy
 * @package App
 * @OA\Schema(
 *     schema="CustomEndoscopyRequest",
 *     type="object",
 *     title="Custom Endoscopy Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="code", type="string")
 *     }
 * )
 */
class CustomEndoscopy extends Model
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
