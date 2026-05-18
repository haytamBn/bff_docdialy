<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class PackObject
 * @package App
 * @OA\Schema(
 *     schema="PackObjectRequest",
 *     type="object",
 *     title="PackObject Request",
 *     required={"name","object"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="object", type="string")
 *     }
 * )
 */
class PackObject extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable = [
        'name', 'object'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'object' => $this->object
        ];
    }

}
