<?php

namespace App\Jobs;

use App\Services\ShareDocumentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Tenancy;
use Throwable;

class ShareDocumentWithDoctorJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $document;
    public $tenant_id;
    public $tenant_patient_id;
    public $is_temp;
    public $batch_uuid;
    public $central_doctor_id;
    public $tenant_doctor_id;

    public function __construct(
        $document,
        $tenant_id,
        $tenant_patient_id,
        bool $is_temp,
        string $batch_uuid,
        string $central_doctor_id,
        string $tenant_doctor_id
    ) {
        $this->document = $document;
        $this->tenant_id = $tenant_id;
        $this->tenant_patient_id = $tenant_patient_id;
        $this->is_temp = $is_temp;
        $this->batch_uuid = $batch_uuid;
        $this->central_doctor_id = $central_doctor_id;
        $this->tenant_doctor_id = $tenant_doctor_id;
    }

    public function handle(ShareDocumentService $share_service): void
    {
        try {
            $tenant = Tenancy::find($this->tenant_id);

            $result = $share_service->share(
                $this->document,
                $tenant,
                $this->tenant_patient_id,
                $this->is_temp,
                $this->batch_uuid,
                $this->central_doctor_id,
                $this->tenant_doctor_id
            );

            if (isset($result['success']) && $result['success'] === false) {
                Log::channel('storage')->error('Sharing failed in ShareDocumentWithDoctorJob', [
                    'document_id' => $this->document->id,
                    'message' => $result['message'],
                ]);
            }

            // notif job here later
        } catch (Throwable $e) {
            Log::channel('storage')->error('Exception in ShareDocumentWithDoctorJob', [
                'document_id' => $this->document->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
