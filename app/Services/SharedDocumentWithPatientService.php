<?php

namespace App\Services;

use App\Jobs\CreateNotificationJob;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralSharedDocuments;
use App\Models\Central\MedicalDocumentCategory;
use App\PatientDocument;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SharedDocumentWithPatientService
{
    public function share(
        $document,
        $tenant_id,
        $tenant_patient_id,
        ?string $batch_uuid,
        string $central_doctor_id,
        string $tenant_doctor_id,
        string $medical_document_category_key,
        $already_uploaded_document
    ) {
        $shared_document = $this->createPermanentCopy($document, $tenant_id, $tenant_patient_id,
            $medical_document_category_key, $already_uploaded_document);

        if ($shared_document === false) {
            Log::channel('storage')->error('central_document_file_does_not_exist', [
                'document_id' => $document->id,
                'tenant_id' => $tenant_id,
                'tenant_patient_id' => $tenant_patient_id,
            ]);
            return ['success' => false, 'message' => 'central_document_file_does_not_exist'];
        }

        return $this->createCentralSharedDocument($document, $tenant_patient_id, $shared_document,
            false,
            $batch_uuid, $central_doctor_id, $tenant_doctor_id, $tenant_id);
    }


    protected function createPermanentCopy(
        $document,
        $tenant_id,
        $tenant_patient_id,
        $medical_document_category_key,
        $already_uploaded_document = null
    ) {
        if ($already_uploaded_document) {
            $already_uploaded_document->is_shared_by_doctor = true;
            $already_uploaded_document->save();
            return $already_uploaded_document;
        }
        $source_path = $document->path;
        $new_path = "$tenant_id/patients/$tenant_patient_id/" . now()->timestamp;

        if (!Storage::disk('scaleway')->exists($source_path . '/' . $document->name)) {
            return false;
        }

        Storage::disk('scaleway')->copy($source_path . '/' . $document->name, $new_path . '/' . $document->name);
        $category_key = $medical_document_category_key ?? 'parapharmacy_medicines';
        $category = MedicalDocumentCategory::where('key', $category_key)->first();

        return PatientDocument::create([
            'patient_id' => $tenant_patient_id,
            'name' => $document->name,
            'path' => $new_path,
            'comment' => $document->comment,
            'size' => $document->size,
            'type' => 'medical_document',
            'medical_document_category_id' => $category->id,
            'mime_type' => $document->mime_type,
            'is_temp' => false,
            'is_shared_by_doctor' => true
        ]);
    }

    protected function createCentralSharedDocument(
        $document,
        $tenant_patient_id,
        $sharedDoc,
        $is_temp,
        $batch_uuid,
        $central_doctor_id,
        $tenant_doctor_id,
        $tenant_id
    ) {
        $csd = CentralSharedDocuments::create([
            'central_patient_id' => $document->central_patient_id,
            'central_doctor_id' => $central_doctor_id,
            'central_doctor_tenant_id' => $tenant_doctor_id,
            'central_patient_document_id' => $document->id,
            'tenant_document_id' => $sharedDoc->id,
            'tenant_id' => $tenant_id,
            'tenant_patient_id' => $tenant_patient_id,
            'is_temp' => $is_temp,
            'document_path' => $sharedDoc->path,
            'document_name' => $sharedDoc->name,
            'batch_uuid' => $batch_uuid,
            'shared_with' => 'patient',
            'shared_at' => now()->timestamp,
        ]);

        $central_doctor = CentralDoctor::find($central_doctor_id);
        $title = __('documents.documents_shared_title', [], optional($document->profile)->device_language ?? "fr");
        $body = __(
            'documents.documents_shared_body',
            ['doctor' => optional($central_doctor)->name],
            optional($document->profile)->device_language ?? "fr"
        );

        $notification_data = [
            [
                'type' => 'document',
                'central_patient_id' => $document->central_patient_id,
                'tenant_id' => $tenant_id,
                'title' => 'shared_document',
                'content' => $body,
                'push_notifiable_id' => $document->id,
                'push_notifiable_type' => 'App\Models\Central\CentralSharedDocuments',
                'fcm_token' => optional($document->profile)->fcm_token ?? null,
                'push_notification_title' => $title,
                'batch_uuid' => $batch_uuid
            ]
        ];
        CreateNotificationJob::dispatch($notification_data);

        return $csd;
    }
}
