<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class SpokenLanguage
 * @package App
 * @OA\Schema(
 *     schema="SpokenLanguageRequest",
 *     type="object",
 *     title="SpokenLanguage Request",
 *     required={"label"},
 *     properties={
 *         @OA\Property(property="label", type="string"),
 *     }
 * )
 */
class SpokenLanguage extends Model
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
        'label',
    ];
}
