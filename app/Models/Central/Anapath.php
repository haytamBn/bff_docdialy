<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Anapath
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="AnapathRequest",
 *     type="object",
 *     title="Anapath Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="code", type="string")
 *     }
 * )
 */
class Anapath extends Model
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
