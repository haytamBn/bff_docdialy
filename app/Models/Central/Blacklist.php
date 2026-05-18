<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class Blacklist extends Model
{
    protected $connection;
    protected $fillable = [
        'patient_uuid',
        'reason',
        'blacklisted_until',
        'is_permanent',
    ];

    protected $casts = [
        'patient_uuid' => 'string',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') === 'testing' ? 'sqlite' : 'pgsql';
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'reason' => $this->reason ?? null,
            'blacklisted_until' => $this->blacklisted_until ?? null,
            'is_permanent' => $this->is_permanent ?? null
        ];
    }
}
