<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class SubscriptionPack
 * @package App
 * @OA\Schema(
 *     schema="SubscriptionPackRequest",
 *     type="object",
 *     title="SubscriptionPack Request",
 *     required={
 *         "cabinet_id",
           "subscription_id",
           "pack_id",
           "start_date",
           "end_date",
           "unit",
           "pack_limit",
           "price",
       },
 *     properties={
 *         @OA\Property(property="cabinet_id", type="integer"),
 *         @OA\Property(property="subscription_id", type="integer"),
 *         @OA\Property(property="pack_id", type="integer"),
 *         @OA\Property(property="start_date", type="integer"),
 *         @OA\Property(property="end_date", type="integer"),
 *         @OA\Property(property="unit", type="string"),
 *         @OA\Property(property="pack_limit", type="integer"),
 *         @OA\Property(property="price", type="float"),
 *     }
 * )
 */
class SubscriptionPack extends Model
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
        "cabinet_id",
        "subscription_id",
        "pack_id",
        "start_date",
        "end_date",
        "unit",
        "pack_limit",
        "price",
        "isActive"
    ];


    public function pack() {
        if($this->pack_id) return $this->belongsTo('App\Models\Central\Pack');
        return null;
    }
}
