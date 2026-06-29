<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ModelTrainingRun extends Model
{
    protected $connection;

    protected $casts = [
        'id' => 'string',
        'confusion_matrix' => 'array',
        'accuracy' => 'float',
        'precision_score' => 'float',
        'recall_score' => 'float',
        'f1_score' => 'float',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    protected $fillable = [
        'ml_model_id',
        'training_size',
        'test_size',
        'accuracy',
        'precision_score',
        'recall_score',
        'f1_score',
        'confusion_matrix',
        'status',
        'error_message',
        'started_at',
        'finished_at',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($run) {
            $run->id = (string) Str::uuid();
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

    public function model()
    {
        return $this->belongsTo('App\Models\Central\MLModel', 'ml_model_id');
    }

    public function classifications()
    {
        return $this->hasMany('App\Models\Central\CabinetClassification', 'training_run_id');
    }
}
