<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BillsHistory extends Model
{
    use SoftDeletes;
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
        'cabinet_id', 'coupon_id', 'offer_id', 'pack_id', 'payment_type', 'reference_cheque', 'offer_price_id',
        'user_id',
    ];

    protected $appends = ['cabinet_name', 'offer_name', 'pack_name', 'coupon_code', 'user_full_name', 'price'];
    protected $hidden = ['cabinet','offer', 'pack', 'coupon', 'user'];
    public function cabinet()
    {
        if ($this->cabinet_id) return $this->belongsTo('App\Models\Central\Cabinet')->withTrashed();
        return null;
    }

    public function offer()
    {
        if ($this->offer_id) return $this->belongsTo('App\Models\Central\Offer')->withTrashed();
        return null;
    }

    public function offerPrice()
    {
        if ($this->offer_price_id) return $this->belongsTo('App\Models\Central\OfferPrice');
        return null;
    }

    public function pack()
    {
        if ($this->pack_id) return $this->belongsTo('App\Models\Central\Pack')->withTrashed();
        return null;
    }

    public function coupon()
    {
        if ($this->coupon_id) return $this->belongsTo('App\Models\Central\Coupon')->withTrashed();
        return null;
    }

    public function user()
    {
        if ($this->user_id) return $this->belongsTo('App\Models\Central\User');
        return null;
    }

    public function getCabinetNameAttribute()
    {
        return $this->cabinet->name;
    }

    public function getOfferNameAttribute()
    {

        return $this->attributes['offer_id'] ? $this->offer->name : '';
    }

    public function getPackNameAttribute()
    {
        return $this->attributes['pack_id'] ? $this->pack->name :  '';
    }

    public function getCouponCodeAttribute()
    {
        return $this->attributes['coupon_id'] ? $this->coupon->code :  '';
    }

    public function getUserFullNameAttribute()
    {
        return $this->attributes['user_id'] ? $this->user->last_name.' '. $this->user->first_name : '';
    }

    public function getPriceAttribute()
    {
        return $this->attributes['offer_price_id'] ? $this->offerPrice->price : $this->pack->price;
    }
}
