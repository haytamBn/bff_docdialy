<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Biology
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="BiologyRequest",
 *     type="object",
 *     title="Biology Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="code", type="string")
 *     }
 * )
 */
class Biology extends Model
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
        'name','code'
    ];
}
