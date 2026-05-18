<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientVaccination extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id',
        'user_id',
        'vaccination_id',
        'status',
        'comment',
        'injection_date',
        'expected_date',
        'lot_number',
        'name',
        'manufacturer',
        'description',
        'threshold',
        'margin',
        'age_days',
        'age_months',
        'age_years',
        'gender',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo('App\User');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function vaccination(): BelongsTo
    {
        return $this->belongsTo(Vaccination::class);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'vaccination' => $this->vaccination ?? null,
            'status' => $this->status ?? null,
            'comment' => $this->comment ?? null,
            'injection_date' => $this->injection_date ?? null,
            'expected_date' => $this->expected_date ?? null,
            'lot_number' => $this->lot_number ?? null,
            'name' => $this->name ?? null,
            'manufacturer' => $this->manufacturer ?? null,
            'description' => $this->description ?? null,
            'threshold' => $this->threshold ?? null,
            'margin' => $this->margin ?? null,
            'age_days' => $this->age_days ?? null,
            'age_months' => $this->age_months ?? null,
            'age_years' => $this->age_years ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }

    public function toArrayWithAllData(): array
    {
        return [
            'id' => $this->id,
            'patient' => $this->patient ?? null,
            'doctor' => $this->user ?? null,
            'vaccination' => $this->vaccination ?? null,
            'status' => $this->status ?? null,
            'comment' => $this->comment ?? null,
            'injection_date' => $this->injection_date ?? null,
            'expected_date' => $this->expected_date ?? null,
            'lot_number' => $this->lot_number ?? null,
            'name' => $this->name ?? null,
            'manufacturer' => $this->manufacturer ?? null,
            'description' => $this->description ?? null,
            'threshold' => $this->threshold ?? null,
            'margin' => $this->margin ?? null,
            'age_days' => $this->age_days ?? null,
            'age_months' => $this->age_months ?? null,
            'age_years' => $this->age_years ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
