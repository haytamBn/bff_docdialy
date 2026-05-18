<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;


/**
 * Class OfferPrice
 * @package App
 * @OA\Schema(
 *     schema="OfferPriceRequest",
 *     type="object",
 *     title="Offer Price Request",
 *     required={"price","duration"},
 *     properties={
 *         @OA\Property(property="price", type="float"),
 *         @OA\Property(property="offer_id", type="integer"),
 *         @OA\Property(property="duration", type="integer"),
 *     }
 * )
 */
class OfferPrice extends Model
{
    protected $connection;


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->connection = env('APP_ENV')=='testing' ? 'sqlite' : 'pgsql';
    }


    protected $fillable=[
        'offer_id' ,'price' ,'duration'
    ];
}
