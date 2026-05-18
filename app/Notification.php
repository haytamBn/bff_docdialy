<?php

namespace App;

use App\Models\Central\CentralPatient;
use App\Models\Central\CentralSharedDocuments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;


class Notification extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'central_chat_room_id',
        'central_patient_id',
        'central_shared_document_id',
        'tenant_id',
        'tenant_doctor_id',
        'type',
        'title',
        'content',
        'is_read',
        'is_visited',
        'push_notifiable_type',
        'push_notifiable_id',
        'lang',
        'batch_uuid',
        'scheduled_date_timestamp',
        'scheduled_date'
    ];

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

    public function centralSharedDocument(): BelongsTo
    {
        return $this->belongsTo(CentralSharedDocuments::class);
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
    public function showToArray(): array
    {
        $type = $this->type ?? 'document';
        switch ($type) {
            case 'document':
                $custom_data = [
                    'medical_document' => optional(optional(optional($this->centralSharedDocument)->centralPatientDocument)->medicalDocumentCategory)->name_fr,
                    'is_temp' => optional($this->centralSharedDocument)->is_temp,
                    'shared_at' => optional($this->centralSharedDocument)->shared_at,

                    'central_patient_first_name' => optional($this->centralPatient)->first_name,
                    'central_patient_last_name' => optional($this->centralPatient)->last_name,
                    'central_patient_gender' => optional($this->centralPatient)->gender,
                ];
                break;
            case 'vaccination':
                $push_notifiable = optional($this)->pushNotifiable;
                $custom_data = [
                    'patient_id' => optional(optional($push_notifiable)->patient)->id,
                    'patient_first_name' => optional(optional($push_notifiable)->patient)->first_name,
                    'patient_last_name' => optional(optional($push_notifiable)->patient)->last_name,
                    'patient_gender' => optional(optional($push_notifiable)->patient)->civility,

                    'expected_date' => optional($push_notifiable)->expected_date,
                    'vaccination_name' => optional($push_notifiable)->name
                        ?? optional(optional($push_notifiable)->vaccination)->name,
                ];
                break;
            default:
                $custom_data = [];
                break;
        }
        return array_merge($custom_data, [
            'id' => $this->id,
            'tenant_id' => $this->tenant_id ?? null,
            'tenant_doctor_id' => $this->tenant_doctor_id ?? null,
            'title' => $this->title ?? null,
            'content' => $this->content ?? null,
            'type' => $type,
            'is_read' => $this->is_read ?? false,
            'is_visited' => $this->is_visited ?? false,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ]);
    }
}
