<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Medicine
 * @package App
 * @OA\Schema(
 *     schema="MedicineRequest",
 *     type="object",
 *     title="Medicine Request",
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
class Medicine extends Model
{

    protected $connection;


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV')=='testing' ? 'sqlite' : 'pgsql';
    }



    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name','dci','dosage','pg','unit'
    ];
}
