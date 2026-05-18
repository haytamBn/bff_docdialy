<?php

namespace App\Services\CentralPatientDocument;

use App\Models\Central\CentralPatientDocument;
use App\Services\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Destroy extends Service
{
    private $document_id;

    private $document;

    public function __construct($document_id, $document, Request $request)
    {
        parent::__construct($request);
        $this->document_id = $document_id;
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
     * Destroy document file in the cloud.
     */
    private function destroy_file_in_cloud()
    {
        $success = Storage::delete($this->document);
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
     * Destroy document in the database.
     */
    private function destroy_document_record()
    {
        $document = CentralPatientDocument::find($this->document_id);
        $success = $document->delete();
        if (!$success) {
            $this->update_result(
                $success,
                [],
                [
                    'Destroy failed when trying to delete file in the database.',
                ]);
        }
        return $success;
    }
}
