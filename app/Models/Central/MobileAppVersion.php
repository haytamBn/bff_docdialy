<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class MobileAppVersion
 * @package App
 * @OA\Schema(
 *     schema="MobileAppVersionRequest",
 *     type="object",
 *     title="MobileAppVersion Request",
 *     required={"version"},
 *     properties={
 *         @OA\Property(property="version", type="string"),
 *         @OA\Property(property="os_type", type="string"),
 *         @OA\Property(property="description", type="text"),
 *         @OA\Property(property="min_supported_version", type="string"),
 *         @OA\Property(property="grace_period_end", type="timestamp"),
 *     }
 * )
 */
class MobileAppVersion extends Model
{
    protected $connection;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'version',
        'os_type',
        'description',
        'min_supported_version',
        'grace_period_end'
    ];

    protected $casts = [
        'grace_period_end' => 'datetime'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function centralPatientAppVersions(): HasMany
    {
        return $this->hasMany(CentralPatientMobileAppVersion::class);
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
            'version' => $this->version ?? null,
            'min_supported_version' => $this->min_supported_version ?? null,
            'os_type' => $this->os_type,
            'description' => $this->description ?? null,
            'grace_period_end' => $this->grace_period_end ? $this->grace_period_end->getTimestamp() : null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
