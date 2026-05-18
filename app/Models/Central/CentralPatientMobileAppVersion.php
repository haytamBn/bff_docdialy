<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class CentralPatientMobileAppVersion
 * @package App
 * @OA\Schema(
 *     schema="CentralPatientMobileAppVersionRequest",
 *     type="object",
 *     title="CentralPatientMobileAppVersion Request",
 *     required={"device_id", "mobile_type", "mobile_app_version_id"},
 *     properties={
 *         @OA\Property(property="device_id", type="string"),
 *         @OA\Property(property="central_patient_id", type="uuid"),
 *         @OA\Property(property="mobile_app_version_id", type="integer")
 *     }
 * )
 */
class CentralPatientMobileAppVersion extends Model
{
    protected $connection;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'central_patient_id',
        'mobile_app_version_id',
        'device_id',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function centralPatient(): BelongsTo
    {
        return $this->belongsTo(CentralPatient::class);
    }

    public function mobileAppVersion(): BelongsTo
    {
        return $this->belongsTo(MobileAppVersion::class);
    }

    public function deviceId(): BelongsTo
    {
        return $this->belongsTo(DeviceId::class, 'device_id');
    }

    /**
     * Transform the resource into an array.
     *
     * @return array
     */
    public function mobileToArray(): array
    {
        return [
            'id' => $this->id,
            'central_patient' => $this->centralPatient->mobileToArray() ?? null,
            'mobile_app_version' => $this->mobileAppVersion->mobileToArray() ?? null,
            'device' => $this->deviceId->mobileToArray() ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
