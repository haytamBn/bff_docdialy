<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class DeviceId
 * @package App
 * @OA\Schema(
 *     schema="DeviceIdRequest",
 *     type="object",
 *     title="DeviceId Request",
 *     required={"device_id"},
 *     properties={
 *         @OA\Property(property="os_type", type="string")
 *     }
 * )
 */
class DeviceId extends Model
{
    protected $connection;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'device_id',
        'mobile_type'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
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
            'device_id' => $this->device_id ?? null,
            'os_type' => $this->mobile_type,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
