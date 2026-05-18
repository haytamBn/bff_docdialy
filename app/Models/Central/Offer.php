<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Offer
 * @package App
 * @OA\Schema(
 *     schema="OfferRequest",
 *     type="object",
 *     title="Offer Request",
 *     required={"name","price_month","nbr_patients","nbr_minutes_teleconsultation","nbr_users","storage_size"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="nbr_patients", type="integer"),
 *         @OA\Property(property="nbr_minutes_teleconsultation", type="integer"),
 *         @OA\Property(property="storage_size", type="integer"),
 *         @OA\Property(property="nbr_users", type="integer"),
 *         @OA\Property(property="nbr_sms", type="integer"),
 *         @OA\Property(property="customized", type="boolean"),
 *         @OA\Property(property="active", type="boolean"),
 *         @OA\Property(property="prices", type="array",
 *              @OA\Items(ref="#/components/schemas/OfferPriceRequest"),
 *          description="array of prices ",
 *          example="['duration' :1, 'price':250]"
 *          ),
 *     }
 * )
 */
class Offer extends Model
{
    use SoftDeletes;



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
        "name",
        "nbr_patients",
        "nbr_minutes_teleconsultation",
        "storage_size",
        "nbr_users",
        "nbr_sms",
        "customized",
        "active"
    ];

    public function prices()
    {
        return $this->hasMany('App\Models\Central\OfferPrice');
    }

    /**
     * Set active state for the offer record.
     */
    public function toggleActivate(Bool $value): void
    {
        $this->active = $value;
        $this->save();
    }
}
