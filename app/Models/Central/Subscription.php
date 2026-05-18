<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Subscription
 * @package App
 * @OA\Schema(
 *     schema="SubscriptionRequest",
 *     type="object",
 *     title="Subscription Request",
 *     required={"offer_id","cabinet_id","start_date","end_date","nbr_patients","nbr_minutes_teleconsultation","nbr_users","storage_size"},
 *     properties={
 *         @OA\Property(property="offer_id", type="integer"),
 *         @OA\Property(property="cabinet_id", type="integer"),
 *         @OA\Property(property="start_date", type="integer"),
 *         @OA\Property(property="end_date", type="integer"),
 *         @OA\Property(property="price", type="float"),
 *         @OA\Property(property="nbr_patients", type="integer"),
 *         @OA\Property(property="nbr_minutes_teleconsultation", type="integer"),
 *         @OA\Property(property="nbr_users", type="integer"),
 *         @OA\Property(property="nbr_sms", type="integer"),
 *         @OA\Property(property="nbr_sms_booking", type="integer"),
 *         @OA\Property(property="storage_size", type="integer")
 *     }
 * )
 */
class Subscription extends Model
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
        "offer_id",
        "cabinet_id",
        "start_date",
        "end_date",
        "price",
        "nbr_patients",
        "nbr_minutes_teleconsultation",
        "nbr_users",
        "nbr_sms",
        "nbr_sms_booking",
        "storage_size",
        "isActive"
    ];

    public function offer() {
        if($this->offer_id) return $this->belongsTo('App\Models\Central\Offer');
        return null;
    }
}
