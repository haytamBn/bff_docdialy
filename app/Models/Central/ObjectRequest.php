<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class ObjectRequest
 * @package App
 * @OA\Schema(
 *     schema="ObjectRequest",
 *     type="object",
 *     title="type objects request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="title", type="string"),
 *     }
 * )
 */
class ObjectRequest extends Model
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
        'title', 'title_ar', 'title_en'
    ];
}
