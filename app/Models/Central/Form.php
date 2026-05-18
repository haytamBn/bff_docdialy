<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Form
 * @package App
 * @OA\Schema(
 *     schema="FormRequest",
 *     type="object",
 *     title="Form Request",
 *     required={"json", "mockup", "active"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="json", type="string"),
 *         @OA\Property(property="mockup", type="boolean"),
 *         @OA\Property(property="active", type="boolean"),
 *     }
 * )
 */
class Form extends Model
{
    protected $connection;


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV')=='testing' ? 'sqlite' : 'pgsql';
    }
    protected $fillable = ['name', 'json', 'active'];
}
