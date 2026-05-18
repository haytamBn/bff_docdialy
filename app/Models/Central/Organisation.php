<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Organisation
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="OrganisationRequest",
 *     type="object",
 *     title="Organisation Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="description", type="string"),
 *         @OA\Property(property="country", type="number")
 *     }
 * )
 */
class Organisation extends Model
{
    protected $connection;


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'description', 'country_id'
    ];

    /**
     * Get the country record associated with the organisation.
     */
    public function country()
    {
        return $this->belongsTo('App\Models\Central\Country')->withTrashed();
    }
}
