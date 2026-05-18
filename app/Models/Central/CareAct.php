<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Exam
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="CareActRequest",
 *     type="object",
 *     title="CareAct Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="code", type="string")
 *     }
 * )
 */
class CareAct extends Model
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
        'name','code','name_en','name_ar','speciality_id'
    ];

    public function speciality()
    {
        return $this->belongsTo(Speciality::class);
    }
}
