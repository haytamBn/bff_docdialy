<?php

namespace App\Services;

use App\Models\Central\CentralSharedDocuments;
use App\Notification;
use App\PatientDocument;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ShareDocumentService
{
    public function share(
        $document,
        $tenant,
        $tenant_patient_id,
        bool $is_temp,
        ?string $batch_uuid,
        string $central_doctor_id,
        string $tenant_doctor_id
    ) {
        $shared_document = $is_temp
            ? $this->createTemporaryShare($document, $tenant_patient_id, $tenant)
            : $this->createPermanentCopy($document, $tenant_patient_id, $tenant);

        if ($shared_document === false) {
            Log::channel('storage')->error('central_document_file_does_not_exist', [
                'document_id' => $document->id,
                'tenant_id' => $tenant->id,
                'tenant_patient_id' => $tenant_patient_id,
            ]);
            return ['success' => false, 'message' => 'central_document_file_does_not_exist'];
        }

        return $this->createCentralSharedDocument($document, $tenant->id, $tenant_patient_id, $shared_document,
            $is_temp,
            $batch_uuid, $central_doctor_id, $tenant_doctor_id,
            $tenant);
    }

    protected function createTemporaryShare($document, $tenant_patient_id, $tenant)
    {
        return $tenant->run(function () use ($document, $tenant_patient_id) {
            return PatientDocument::create([
                'patient_id' => $tenant_patient_id,
                'name' => $document->name,
                'path' => $document->path,
                'comment' => $document->comment,
                'size' => $document->size,
                'type' => 'medical_document',
                'medical_document_category_id' => $document->medical_document_category_id,
                'mime_type' => $document->mime_type,
                'is_temp' => true,
            ]);
        });
    }

    protected function createPermanentCopy($document, $tenant_patient_id, $tenant)
    {
        $source_path = $document->path;
        $new_path = "$tenant->id/patients/$tenant_patient_id/" . now()->timestamp;

        if (!Storage::disk('scaleway')->exists($source_path . '/' . $document->name)) {
            return false;
        }

        Storage::disk('scaleway')->copy($source_path . '/' . $document->name, $new_path . '/' . $document->name);

        return $tenant->run(function () use ($document, $tenant_patient_id, $new_path) {
            return PatientDocument::create([
                'patient_id' => $tenant_patient_id,
                'name' => $document->name,
                'path' => $new_path,
                'comment' => $document->comment,
                'size' => $document->size,
                'type' => 'medical_document',
                'medical_document_category_id' => $document->medical_document_category_id,
                'mime_type' => $document->mime_type,
                'is_temp' => true,
            ]);
        });
    }

    protected function createCentralSharedDocument(
        $document,
        $tenant_id,
        $tenant_patient_id,
        $sharedDoc,
        $is_temp,
        $batch_uuid,
        $central_doctor_id,
        $tenant_doctor_id,
        $tenant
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
            'shared_with' => 'doctor',
            'shared_at' => now()->timestamp,
        ]);

        $tenant->run(function () use ($document, $tenant_id, $tenant_doctor_id, $csd, $batch_uuid) {
            Notification::create([
                'central_patient_id' => $document->central_patient_id ?? null,
                'central_shared_document_id' => $csd->id ?? null,
                'tenant_id' => $tenant_id ?? null,
                'tenant_doctor_id' => $tenant_doctor_id ?? null,
                'type' => 'document',
                'title' => 'shared_document',
                'content' => null,
                'push_notifiable_id' => $csd->id ?? null,
                'push_notifiable_type' => CentralSharedDocuments::class,
                'batch_uuid' => $batch_uuid,
                'lang' => 'fr',
            ]);
        });

        return $csd;
    }
}
