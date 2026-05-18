<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class CentralSharedDocuments extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable = [
        'central_patient_id',
        'central_doctor_id',
        'central_doctor_tenant_id',
        'central_patient_document_id',
        'tenant_document_id',
        'tenant_id',
        'tenant_patient_id',
        'is_temp',
        'shared_at',
        'document_path',
        'document_name',
        'batch_uuid',
        'shared_with'
    ];
    protected $casts = [
        'is_temp' => 'boolean',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    /**
     * Get central doctor record associated with the document.
     */
    public function centralDoctor(): BelongsTo
    {
        return $this->belongsTo(CentralDoctor::class);
    }

    /**
     * Get central patient record associated with the document.
     */
    public function centralPatient(): BelongsTo
    {
        return $this->belongsTo(CentralPatient::class);
    }

    /**
     * Get central patient document record associated with the document.
     */
    public function centralPatientDocument(): BelongsTo
    {
        return $this->belongsTo(CentralPatientDocument::class);
    }

    /**
     * Get the external doctor sharing token associated with the shared document.
     */
    public function externalDoctorSharingToken(): BelongsTo
    {
        return $this->belongsTo(ExternalDoctorSharingToken::class, 'batch_uuid', 'batch_uuid');
    }

    public function getDownloadUrl($expiration = 3600): ?string
    {
        return $this->document_path || $this->document_name ? Storage::temporaryUrl(
            "$this->document_path/$this->document_name",
            now()->addSeconds((int) $expiration)
        ) : null;
    }


    /**
     * Return a custom array for API responses
     */
    public function toExternalDoctorArray(): array
    {
        return [
            'id' => $this->id,
            'document_name' => $this->document_name,
            'document_path' => $this->document_path,
            'shared_at' => $this->shared_at,
            'download_url' => $this->getDownloadUrl(3600),
            'medical_document_category' => optional($this->centralPatientDocument->medicalDocumentCategory)->name_fr ?? null,
        ];
    }
}
