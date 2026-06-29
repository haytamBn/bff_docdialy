<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CabinetBehaviorFeature extends Model
{
    protected $connection;

    protected $casts = [
        'id' => 'string',
        'calculated_at' => 'datetime',
        'total_invoiced_amount' => 'float',
        'total_paid_amount' => 'float',
        'unpaid_amount' => 'float',
        'on_time_payment_rate' => 'float',
        'average_payment_delay_days' => 'float',
        'max_payment_delay_days' => 'float',
        'overdue_rate' => 'float',
        'payment_completion_rate' => 'float',
    ];

    protected $fillable = [
        'cabinet_id',
        'total_invoices',
        'paid_invoices',
        'overdue_invoices',
        'total_invoiced_amount',
        'total_paid_amount',
        'unpaid_amount',
        'on_time_payment_rate',
        'average_payment_delay_days',
        'max_payment_delay_days',
        'reminder_count',
        'overdue_rate',
        'payment_completion_rate',
        'rule_based_classification',
        'training_label',
        'calculated_at',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($feature) {
            $feature->id = (string) Str::uuid();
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

    public function cabinet()
    {
        return $this->belongsTo('App\Models\Central\Cabinet');
    }
}
