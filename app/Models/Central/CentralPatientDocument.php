<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class CentralPatientDocument extends Model
{
    use SoftDeletes;
    protected $connection = 'pgsql';
    protected $fillable = [
        'folder_id', 'name', 'path',
        'comment', 'size', 'public_url',
        'upload_status', 'download_link',
        'type', 'medical_document_category_id', 'central_patient_id', 'mime_type', 'is_temp',
        'is_viewed', 'viewed_at',
    ];

    /**
     * Get the profile record associated with the document.
     */
    public function profile()
    {
        return $this->belongsTo('App\Models\Central\CentralPatient', 'central_patient_id');
    }

    public function mobileToArray($lang = 'fr', $show_share_with = false): array
    {
        $data = [
            'id' => $this->id,
            'folder_id' => $this->folder_id ?? null,
            'name' => $this->name ?? null,
            'path' => $this->path ?? null,
            'comment' => $this->comment ?? null,
            'size' => $this->size ?? null,
            'public_url' => $this->public_url ?? null,
            'type' => $this->type ?? null,
            'medical_document_category' => optional($this->medicalDocumentCategory)->mobileToArray($lang),
            'download_url' => $this->getDownloadUrl(3600),
            'mime_type' => $this->mime_type ?? null,
            'created_by' => $this->getCreatedByData(),
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->created_at ? $this->updated_at->getTimestamp() : null,
            'is_viewed' => $this->isViewed(),
        ];

        if ($show_share_with) {
            $data['shared_with'] = $this->mapSharedDocuments();
        }

        return $data;
    }

    public function getDownloadUrl($expiration)
    {
        return Storage::temporaryUrl(
            "$this->path/$this->name",
            now()->addSeconds(intval($expiration))
        );
    }

    protected function getCreatedByData(): array
    {
        $sharedWithPatient = $this->centralSharedDocuments
            ? $this->centralSharedDocuments->where('shared_with', 'patient')
            : collect();

        if ($sharedWithPatient->isNotEmpty()) {
            $shared = $sharedWithPatient->first();
            return [
                'name' => optional($shared->centralDoctor)->name,
                'professional_status' => optional($shared->centralDoctor)->avatar_json['professional_status'] ?? 'doctor',
                'shared_at' => optional($shared->created_at)->getTimestamp(),
            ];
        }

        return [
            'name' => null,
            'shared_at' => optional($this->created_at)->getTimestamp(),
        ];
    }

    protected function mapSharedDocuments()
    {
        $sharedWithDoctor = $this->centralSharedDocuments
            ? $this->centralSharedDocuments->whereIn('shared_with', ['doctor', 'external_doctor'])
            : collect();

        if ($sharedWithDoctor->isNotEmpty()) {
            return $sharedWithDoctor->sortByDesc('created_at')->map(function ($shared) {
                if ($shared->shared_with === 'doctor') {
                    return [
                        'doctor_name' => optional($shared->centralDoctor)->name,
                        'professional_status' => optional($shared->centralDoctor)->avatar_json['professional_status'] ?? 'doctor',
                        'shared_at' => optional($shared->created_at)->getTimestamp(),
                    ];
                }

                if ($shared->shared_with === 'external_doctor') {
                    $sharingToken = $shared->externalDoctorSharingToken;

                    return [
                        'doctor_name' => optional($sharingToken)->first_name . ' ' . optional($sharingToken)->last_name,
                        'professional_status' => 'doctor',
                        'shared_at' => optional($shared->created_at)->getTimestamp(),
                        'is_external_doctor' => true,
                    ];
                }

                return null;
            })->filter()->values()->all();
        }

        return [];

        // return $this->centralSharedDocuments
        //     ? $this->centralSharedDocuments->map(function ($shared) {
        //         return [
        //             'doctor_name' => optional($shared->centralDoctor)->name,
        //             'professional_status' => optional($shared->centralDoctor)->avatar_json['professional_status'] ?? 'doctor',
        //             'shared_at' => optional($shared->created_at)->getTimestamp(),
        //         ];
        //     })->all()
        //     : [];
    }

    public function isViewed(): bool
    {
        return $this->centralSharedDocuments
                    ->where('shared_with', 'patient')
                    ->isNotEmpty() ? $this->is_viewed : true;
    }

    /**
     * Get the shared document record associated with the document.
     */
    public function centralSharedDocuments()
    {
        return $this->hasMany(CentralSharedDocuments::class);
    }

    /**
     * Get the profile record associated with the document.
     */
    public function medicalDocumentCategory(): BelongsTo
    {
        return $this->belongsTo(MedicalDocumentCategory::class);
    }
}
