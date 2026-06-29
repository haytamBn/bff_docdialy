<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CabinetClassification extends Model
{
    protected $connection;

    protected $casts = [
        'id' => 'string',
        'probabilities' => 'array',
        'confidence_score' => 'float',
        'classified_at' => 'datetime',
    ];

    protected $fillable = [
        'cabinet_id',
        'ml_model_id',
        'training_run_id',
        'predicted_class',
        'confidence_score',
        'probabilities',
        'classification_source',
        'classified_at',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($classification) {
            $classification->id = (string) Str::uuid();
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

    public function model()
    {
        return $this->belongsTo('App\Models\Central\MLModel', 'ml_model_id');
    }

    public function trainingRun()
    {
        return $this->belongsTo('App\Models\Central\ModelTrainingRun', 'training_run_id');
    }
}
