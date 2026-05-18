<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class City
 * @package App
 * @OA\Schema(
 *     schema="CityRequest",
 *     type="object",
 *     title="City Request",
 *     required={"name", "country_id"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="country_id", type="integer"),
 *     }
 * )
 */
class City extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable = ['name', 'country_id'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function country()
    {
        return $this->belongsTo('App\Models\Central\Country')->withTrashed();
    }

    public function asArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'country_id' => $this->country_id
        ];
    }

    public function toArray($lang = 'fr'): array
    {
        $name = $lang === 'ar'
            ? ($this->name_ar ?? null)
            : ($this->name ?? null);
        $defaultArray = parent::toArray();
        $customArray = [
            'name' => $name,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];

        return array_merge($defaultArray, $customArray);
    }
}
