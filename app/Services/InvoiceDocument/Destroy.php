<?php

namespace App\Services\InvoiceDocument;

use App\Models\Central\InvoicesDocuments;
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
        $success = $this->destroy_file_in_cloud() && $this->destroy_document_record();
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
        $success = Storage::delete($this->document->path . '/' . $this->document->name);
        if (!$success)
        {
            $this->update_result(
                $success,
                [],
                [
                    'Destroy failed when trying to delete file in the cloud.',
            ]);
        }
        return $success;
    }

    /**
     * Destroy document in the database.
     */
    private function destroy_document_record()
    {
        $document = InvoicesDocuments::find($this->document->id);
        $success = $document->delete();
        if (!$success)
        {
            $this->update_result(
                $success,
                [],
                [
                    'Destroy failed when trying to delete file in the database.',
            ]);
        }
    }

    private function update_result(Bool $success, Array $data, Array $errors)
    {
        $this->result['success'] = $success;
        $this->result['data'] = array_merge($this->result['data'], $data);
        $this->result['errors'] = array_merge($this->result['errors'], $errors);
    }
}
