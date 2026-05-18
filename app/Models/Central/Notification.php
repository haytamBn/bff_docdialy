<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Notification
 * @package App
 * @OA\Schema(
 *     schema="NotificationRequest",
 *     type="object",
 *     title="Notification Request",
 *     properties={
 *         @OA\Property(property="central_appointment_id", type="integer"),
 *         @OA\Property(property="central_patient_id", type="integer"),
 *         @OA\Property(property="central_chat_room_id", type="integer"),
 *         @OA\Property(property="tenant_id", type="string"),
 *         @OA\Property(property="type", type="string", enum={"appointment","message","push_notification","other"}),
 *         @OA\Property(property="title", type="string"),
 *         @OA\Property(property="is_read", type="boolean"),
 *         @OA\Property(property="content", type="string"),
 *         @OA\Property(property="push_notifiable_type", type="string"),
 *         @OA\Property(property="push_notifiable_id", type="integer"),
 *         @OA\Property(property="lang", type="string", enum={"fr","ar","en","dr"}),
 *         @OA\Property(property="batch_uuid", type="string"),
 *     }
 * )
 */
class Notification extends Model
{
    use SoftDeletes;

    protected $connection;

    protected $fillable = [
        'central_appointment_id',
        'central_chat_room_id',
        'central_patient_id',
        'central_doctor_id',
        'tenant_id',
        'type',
        'title',
        'content',
        'is_read',
        'is_visited',
        'push_notifiable_type',
        'push_notifiable_id',
        'lang',
        'batch_uuid',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    public function centralAppointment(): BelongsTo
    {
        return $this->belongsTo(CentralAppointment::class);
    }

    /*
    public function chatRoom()
    {
        return $this->belongsTo(ChatRoom::class, 'central_chat_room_id');
    }
    */
    public function centralPatient(): BelongsTo
    {
        return $this->belongsTo(CentralPatient::class);
    }

    public function centralDoctor(): BelongsTo
    {
        return $this->belongsTo(CentralDoctor::class);
    }

    public function pushNotifiable(): MorphTo
    {
        return $this->morphTo(null, 'push_notifiable_type', 'push_notifiable_id');
    }

    /**
     * Transform the resource into an array.
     *
     * @return array
     */
    public function mobileToArray($lang = 'fr'): array
    {
        return [
            'id' => $this->id,
            'central_appointment' => $this->centralAppointment ? $this->centralAppointment->mobileToArray($lang) : null,
            // 'central_chat_room_id' => $this->central_chat_room_id ?? null,
            'central_patient_id' => $this->central_patient_id ?? null,
            'central_doctor_id' => $this->central_doctor_id ?? null,
            'tenant_id' => $this->tenant_id ?? null,
            'title' => $this->title ?? null,
            'content' => $this->content ?? null,
            'type' => $this->type,
            'is_read' => $this->is_read,
            'is_visited' => $this->is_visited,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
