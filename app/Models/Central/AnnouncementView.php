<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class AnnouncementView
 * @package App\Models\Central
 *
 * @OA\Schema(
 *     schema="AnnouncementViewRequest",
 *     type="object",
 *     title="Announcement View Request",
 *     required={"announcement_id", "central_patient_id"},
 *     @OA\Property(property="id", type="integer", format="int64", example=1),
 *     @OA\Property(property="announcement_id", type="integer", format="int64", example=5),
 *     @OA\Property(property="central_patient_id", type="integer", format="int64", example=12),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-05-12T14:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-05-12T14:05:00Z")
 * )
 */
class AnnouncementView extends Model
{
    protected $fillable = ['announcement_id', 'central_patient_id'];

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    public function user()
    {
        return $this->belongsTo(CentralPatient::class, 'central_patient_id');
    }
}
