<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class DoctorRecommendation
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="DoctorRecommendationRequest",
 *     type="object",
 *     title="DoctorRecommendation Request",
 *     required={"central_patient_id"},
 *     properties={
 *         @OA\Property(property="central_patient_id", type="string"),
 *         @OA\Property(property="first_name", type="string"),
 *         @OA\Property(property="last_name", type="string"),
 *         @OA\Property(property="country_id", type="integer"),
 *         @OA\Property(property="city_id", type="integer"),
 *         @OA\Property(property="speciality_id", type="integer"),
 *         @OA\Property(property="email", type="email"),
 *         @OA\Property(property="mobile", type="integer"),
 *         @OA\Property(property="source", type="string")
 *     }
 * )
 */
class DoctorRecommendation extends Model
{
    protected $connection;
    protected $fillable = [
        'central_patient_id',
        'first_name',
        'last_name',
        'country_id',
        'city_id',
        'speciality_id',
        'source',
        'email',
        'mobile',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function city(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(City::class)->withTrashed();
    }

    public function country(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Country::class)->withTrashed();
    }

    public function speciality(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Speciality::class);
    }

    public function centralPatient(): BelongsTo
    {
        return $this->belongsTo(CentralPatient::class);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'source' => $this->source ?? 'website',
            'first_name' => $this->first_name ?? null,
            'last_name' => $this->last_name ?? null,
            'email' => $this->email ?? null,
            'mobile' => $this->mobile ?? null,
            'central_patient' => $this->centralPatient ?? null,
            'city' => $this->city ?? null,
            'country' => $this->country ?? null,
            'speciality' => $this->speciality ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
