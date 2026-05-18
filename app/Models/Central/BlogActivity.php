<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class BlogActivity
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="BlogActivityRequest",
 *     type="object",
 *     title="Blog Activity Request",
 *     required={"parameter"},
 *     properties={
 *         @OA\Property(property="blog_id", type="string"),
 *         @OA\Property(property="ip_address", type="string"),
 *         @OA\Property(property="location_country", type="string"),
 *         @OA\Property(property="location_city", type="string"),
 *         @OA\Property(property="ip_address_data", type="json"),
 *     }
 * )
 */
class BlogActivity extends Model
{
    protected $connection;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'blog_id', 'ip_address', 'location_country', 'location_city', 'ip_address_data', 'source'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function blog()
    {
        return $this->belongsTo(Blog::class, 'blog_id');
    }
}
