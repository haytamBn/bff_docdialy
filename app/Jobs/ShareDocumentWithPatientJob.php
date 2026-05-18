<?php

namespace App\Jobs;

use App\Services\SharedDocumentWithPatientService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ShareDocumentWithPatientJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $document;
    public $tenant_id;
    public $tenant_patient_id;
    public $is_temp;
    public $batch_uuid;
    public $central_doctor_id;
    public $tenant_doctor_id;
    public $medical_document_category_key;
    public $already_uploaded_document;

    public function __construct(
        $document,
        $tenant_id,
        $tenant_patient_id,
        string $batch_uuid,
        string $central_doctor_id,
        string $tenant_doctor_id,
        string $medical_document_category_key,
        $already_uploaded_document = null
    ) {
        $this->document = $document;
        $this->tenant_id = $tenant_id;
        $this->tenant_patient_id = $tenant_patient_id;
        $this->batch_uuid = $batch_uuid;
        $this->central_doctor_id = $central_doctor_id;
        $this->tenant_doctor_id = $tenant_doctor_id;
        $this->medical_document_category_key = $medical_document_category_key;
        $this->already_uploaded_document = $already_uploaded_document;
    }

    public function handle(SharedDocumentWithPatientService $share_service): void
    {
        try {

            $result = $share_service->share(
                $this->document,
                $this->tenant_id,
                $this->tenant_patient_id,
                $this->batch_uuid,
                $this->central_doctor_id,
                $this->tenant_doctor_id,
                $this->medical_document_category_key,
                $this->already_uploaded_document
            );

            if (isset($result['success']) && $result['success'] === false) {
                Log::channel('storage')->error('Sharing failed in ShareDocumentWithPatientJob', [
                    'document_id' => $this->document->id,
                    'message' => $result['message'],
                ]);
            }

            // notif job here later
        } catch (Throwable $e) {
            Log::channel('storage')->error('Exception in ShareDocumentWithPatientJob', [
                'document_id' => $this->document->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
