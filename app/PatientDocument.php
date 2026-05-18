<?php

namespace App;

use App\Models\Central\CentralSharedDocument;
use App\Models\Central\CentralSharedDocuments;
use App\Models\Central\MedicalDocumentCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class PatientDocument extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'folder_id', 'name', 'path',
        'comment', 'size', 'unit',
        'upload_status', 'download_link',
        'type', 'medical_document_category_id', 'patient_id', 'mime_type', 'is_temp','is_shared_by_doctor'
    ];


    /**
     * Get the patient record associated with the document.
     */
    public function patient()
    {
        return $this->belongsTo('App\Patient');
    }

    public function getDownloadUrl($expiration)
    {
        return Storage::temporaryUrl(
            "$this->path/$this->name",
            now()->addSeconds(intval($expiration))
        );
    }

    /**
     * Get the profile record associated with the document.
     */
    public function medicalDocumentCategory(): BelongsTo
    {
        return $this->belongsTo(MedicalDocumentCategory::class);
    }

    /**
     * Get central patient document record associated with the document.
     */
    public function centralSharedDocument(): hasOne
    {
        return $this->hasOne(CentralSharedDocuments::class, 'tenant_document_id', 'id')
            ->where('tenant_id', tenant('id'));
    }
}
