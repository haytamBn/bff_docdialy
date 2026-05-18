<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class CentralPatientPackUsage
 * @package App
 * @OA\Schema(
 *     schema="CentralPatientPackUsageRequest",
 *     type="object",
 *     title="Central Patient Pack Usage Request",
 *     required={"central_patient_id","central_patient_pack_id"},
 *     properties={
 *         @OA\Property(property="central_patient_id", type="string"),
 *         @OA\Property(property="central_patient_pack_id", type="integer"),
 *         @OA\Property(property="start_date", type="integer"),
 *         @OA\Property(property="end_date", type="integer"),
 *         @OA\Property(property="unit", type="string"),
 *         @OA\Property(property="pack_limit", type="integer"),
 *         @OA\Property(property="price", type="boolean"),
 *         @OA\Property(property="isActive", type="boolean")
 *     }
 * )
 */
class CentralPatientPackUsage extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable = [
        'central_patient_id',
        'central_patient_pack_id',
        'start_date',
        'end_date',
        'unit',
        'pack_limit',
        'price',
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

    public function centralPatientPack(): BelongsTo
    {
        return $this->belongsTo(CentralPatientPack::class);
    }
}
