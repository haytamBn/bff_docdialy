<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MLModel extends Model
{
    protected $connection;

    protected $table = 'ml_models';

    protected $casts = [
        'id' => 'string',
        'parameters' => 'array',
        'is_active' => 'boolean',
        'trained_at' => 'datetime',
    ];

    protected $fillable = [
        'name',
        'algorithm',
        'version',
        'model_path',
        'parameters',
        'is_active',
        'trained_at',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->id = (string) Str::uuid();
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

    public function trainingRuns()
    {
        return $this->hasMany('App\Models\Central\ModelTrainingRun', 'ml_model_id');
    }

    public function classifications()
    {
        return $this->hasMany('App\Models\Central\CabinetClassification', 'ml_model_id');
    }
}
