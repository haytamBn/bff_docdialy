<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Cgu
 * @package App
 * @OA\Schema(
 *     schema="CguRequest",
 *     type="object",
 *     title="Cgu Request",
 *     required={"name", "content_html"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="content_html", type="string"),
 *         @OA\Property(property="content_json", type="string"),
 *         @OA\Property(property="active", type="boolean"),
 *         @OA\Property(property="publication_date", type="integer"),
 *     }
 * )
 */
class Cgu extends Model
{
    protected $connection;
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'cgu';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'content_html', 'content_json', 'active', 'publication_date'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }
}
