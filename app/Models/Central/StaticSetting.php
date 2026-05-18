<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class StaticSetting extends Model
{
    protected $connection;
    protected $fillable = [
        'key',
        'value',
        'description',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }
}
