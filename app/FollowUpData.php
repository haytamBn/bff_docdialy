<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class FollowUpData
 * @package App
 * @OA\Schema(
 *     schema="FollowUpDataRequest",
 *     type="object",
 *     title="Follow Up Data Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="unity", type="string"),
 *         @OA\Property(property="active", type="boolean"),
 *         @OA\Property(property="linked", type="boolean"),
 *         @OA\Property(property="linked_to", type="integer")
 *     }
 * )
 */
class FollowUpData extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name','unity','active','linked','linked_to', 'isSystem'
    ];

    public function linked_to()
    {
        return $this->belongsTo(FollowUpData::class);
    }
}
