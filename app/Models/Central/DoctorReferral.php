<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class DoctorReferral
 * @package App
 * @OA\Schema(
 *     schema="DoctorReferralRequest",
 *     type="object",
 *     title="Doctor Referral Request",
 *     required={"first_name", "last_name", "speciality_id"},
 *     properties={
 *         @OA\Property(property="first_name", type="string"),
 *         @OA\Property(property="last_name", type="string"),
 *         @OA\Property(property="email", type="string"),
 *         @OA\Property(property="mobile", type="string"),
 *         @OA\Property(property="country_id", type="integer"),
 *         @OA\Property(property="city_id", type="integer"),
 *         @OA\Property(property="speciality_id", type="integer"),
 *         @OA\Property(property="tenant_id", type="string"),
 *         @OA\Property(property="tenant_doctor_id", type="string"),
 *     }
 * )
 */
class DoctorReferral extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable = [
        'first_name',
        'last_name',
        'speciality_id',
        'email',
        'mobile',
        'country_id',
        'city_id',
        'tenant_id',
        'tenant_doctor_id',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function speciality(): BelongsTo
    {
        return $this->belongsTo(Speciality::class);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name ?? null,
            'last_name' => $this->last_name ?? null,
            'speciality' => $this->speciality ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
