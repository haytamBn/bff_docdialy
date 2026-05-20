<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class InvoiceHistory extends Model
{
    protected $connection;
    protected $casts = [
        'id' => 'string'
    ];

    protected $fillable = [
        'invoice_id',
        'user_id',
        'action',
        'details'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($history) {
            $history->id = (string) Str::uuid();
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
}
