<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Contact
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="ContactRequest",
 *     type="object",
 *     title="Contact Request",
 *     properties={
 *         @OA\Property(property="first_name", type="string"),
 *         @OA\Property(property="last_name", type="string"),
 *         @OA\Property(property="email", type="string"),
 *         @OA\Property(property="mobile", type="string"),
 *         @OA\Property(property="message", type="text")
 *     }
 * )
 */
class Contact extends Model
{
    protected $connection;
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'mobile',
        'message',
        'city_id',
        'source'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }
}
