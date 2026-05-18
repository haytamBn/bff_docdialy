<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class Country
 * @package App
 * @OA\Schema(
 *     schema="CountryRequest",
 *     type="object",
 *     title="Country Request",
 *     required={"name", "language", "code", "currency"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="language", type="string"),
 *         @OA\Property(property="code", type="string"),
 *         @OA\Property(property="currency", type="string"),
 *         @OA\Property(property="active", type="boolean"),
 *     }
 * )
 */
class Country extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable = ['label', 'name', 'language', 'code', 'currency', 'active'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function cities()
    {
        return $this->hasMany('App\Models\Central\City');
    }

    public function organisations()
    {
        return $this->hasMany('App\Models\Central\Organisation');
    }

    public function mobileToArray($lang = 'fr'): array
    {
        $cities = [];
        foreach ($this->cities as $city) {
            $c['id'] = $city['id'];
            $c['name'] = $lang === 'ar' ? ($city['name_ar'] ?? $city['name']) : $city['name'];
            $cities[] = $c;
        }

        return [
            'id' => $this->id,
            'name' => $this->name ?? null,
            'code' => $this->code ?? null,
            'currency' => $this->currency ?? null,
            'cities' => $cities,
        ];
    }
}
