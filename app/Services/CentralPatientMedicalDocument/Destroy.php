<?php

namespace App\Services\CentralPatientMedicalDocument;

use App\Models\Central\CentralPatient;
use App\Models\Central\CentralPatientPackUsage;
use App\Services\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Destroy extends Service
{
    private $document;

    public function __construct($document, Request $request)
    {
        parent::__construct($request);
        $this->document = $document;
    }

    /**
     * Main execute function.
     * destroy_file_in_cloud()
     * destroy_document_record()
     */
    public function execute()
    {
        $file_deleted = $this->destroy_file_in_cloud();
        $record_deleted = $this->destroy_document_record();
        $success = $file_deleted && $record_deleted;
        $this->update_result(
            $success,
            [],
            []
        );

        return parent::execute($this->request);
    }

    /**
     * Destroy a document file in the cloud.
     */
    private function destroy_file_in_cloud()
    {
        $success = false;
        $disk = Storage::disk('scaleway');
        $path = rtrim($this->document->path, '/') . '/' . $this->document->name;
        if ($disk->exists($path)) {
            $success = $disk->delete($path);
        }
        if (!$success) {
            $this->update_result(
                $success,
                [],
                [
                    'Destroy failed when trying to delete file in the cloud.',
                ]
            );
        }
        return $success;
    }

    private function update_result(bool $success, array $data, array $errors)
    {
        $this->result['success'] = $success;
        $this->result['data'] = array_merge($this->result['data'], $data);
        $this->result['errors'] = array_merge($this->result['errors'], $errors);
    }

    /**
     * Destroy a document in the database.
     */
    private function destroy_document_record()
    {
        $document = $this->document;
        $size = $document->size;
        $success = $document->delete();
        if (!$success) {
            $this->update_result(
                $success,
                [],
                [
                    'Destroy failed when trying to delete file in the database.',
                ]);
        }


        $central_patient = CentralPatient::find($this->document->central_patient_id);
        if ($central_patient->storage_size >= $size) {
            $central_patient->storage_size -= $size;
            $central_patient->save();
            return $success;
        }
        
        $central_patient_pack_usage = CentralPatientPackUsage::query()
            ->where('central_patient_id', $this->document->central_patient_id)
            ->where('pack_limit', '>=', $size)
            ->first();
        if ($central_patient_pack_usage) {
            $central_patient_pack_usage->pack_limit -= $size;
            $central_patient_pack_usage->save();
        }
        return $success;
    }
}
