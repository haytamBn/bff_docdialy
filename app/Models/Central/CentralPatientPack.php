<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class CentralPatientPack
 * @package App
 * @OA\Schema(
 *     schema="CentralPatientPackRequest",
 *     type="object",
 *     title="Central Patient Pack Request",
 *     required={"name","unit","pack_limit","price","pack_object_id"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="unit", type="string"),
 *         @OA\Property(property="price", type="float"),
 *         @OA\Property(property="pack_object_id", type="integer"),
 *         @OA\Property(property="pack_limit", type="integer"),
 *         @OA\Property(property="duration", type="integer"),
 *         @OA\Property(property="customized", type="boolean"),
 *         @OA\Property(property="active", type="boolean")
 *     }
 * )
 */
class CentralPatientPack extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable = [
        'name',
        'unit',
        'pack_object_id',
        'pack_limit',
        'price',
        'duration',
        'is_customized',
        'is_active',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function packObject(): BelongsTo
    {
        return $this->belongsTo(PackObject::class);
    }

    /**
     * Set an active state for the pack record.
     */
    public function toggleActivate(bool $value): void
    {
        $this->is_active = $value;
        $this->save();
    }

    public function packUsages()
    {
        return $this->hasMany(CentralPatientPackUsage::class);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name ?? null,
            'unit' => $this->unit ?? null,
            'pack_limit' => $this->pack_limit ?? null,
            'price' => $this->price ?? null,
            'duration' => $this->duration ?? null,
            'active' => $this->is_active ?? false,
            'pack_object' => optional($this->packObject)->name ?? null,
            'pack_object_id ' => $this->pack_object_id ?? null,
        ];
    }

    public function mobileToArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name ?? null,
            'unit' => $this->unit ?? null,
            'pack_limit' => $this->pack_limit ?? null,
            'price' => $this->price ?? null,
            'duration' => $this->duration ?? null,
            'active' => $this->is_active ?? false,
            'pack_object' => optional($this->packObject)->name ?? null,
            'pack_object_id ' => $this->pack_object_id ?? null,
        ];
    }
}
