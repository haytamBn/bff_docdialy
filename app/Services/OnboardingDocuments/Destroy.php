<?php

namespace App\Services\OnboardingDocuments;

use App\Models\Central\BlogsDocuments;
use App\Models\Central\OnboardingDocuments;
use App\Services\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Destroy extends Service
{
    private $file;

    public function __construct($file, Request $request)
    {
        parent::__construct($request);
        $this->file = $file;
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
        $success = Storage::delete($this->file->path . '/' . $this->file->name);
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
        $document = OnboardingDocuments::find($this->file->id);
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
