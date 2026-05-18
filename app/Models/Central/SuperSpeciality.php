<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;


/**
 * Class SuperSpeciality
 * @package App
 * @OA\Schema(
 *     schema="SuperSpecialityRequest",
 *     type="object",
 *     title="SuperSpeciality Request",
 *     required={"speciality_id", "name_fr"},
 *     properties={
 *         @OA\Property(property="speciality_id", type="integer"),
 *         @OA\Property(property="name_en", type="string"),
 *         @OA\Property(property="name_fr", type="string"),
 *         @OA\Property(property="name_ar", type="string"),
 *     }
 * )
 */
class SuperSpeciality extends Model
{
    protected $connection;


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected $fillable = ['name_en', 'name_fr','name_ar','speciality_id'];


}
