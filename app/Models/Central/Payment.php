<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Payment extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $casts = [
        'id' => 'string'
    ];

    protected $fillable = [
        'invoice_id',
        'amount',
        'payment_date',
        'payment_method',
        'transaction_reference',
        'comment',
        'user_id'
    ];


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($payment) {
            $payment->id = (string) Str::uuid();
        });
    }

    public function getIncrementing()
    {
        return false;
    }

    public function getKeyType()
    {
        return 'string';
    }

    public function invoice()
    {
        return $this->belongsTo('App\Models\Central\Invoice');
    }

    public function user()
    {
        return $this->belongsTo('App\Models\Central\User');
    }

    public function attachments()
    {
        return $this->hasMany('App\Models\Central\PaymentAttachment');
    }
}
