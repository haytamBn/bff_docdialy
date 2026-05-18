<?php

namespace App\Services\OnboardingDocuments;

use App\Models\Central\Blog;
use App\Models\Central\BlogsDocuments;
use App\Models\Central\Onboarding;
use App\Models\Central\OnboardingDocuments;
use App\Services\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Create extends Service
{
    private $id;
    private $file;


    public function __construct(Request $request, $file, $id)
    {
        parent::__construct($request);
        $this->id = $id;
        $this->file = $file;
    }

    /**
     * Main execute function.
     * check_size()
     * upload_file()
     */
    public function execute()
    {
        $this->upload_file($this->file);
        return parent::execute();
    }

    private function upload_file($file)
    {
        /**
         * upload file using Storage::put()
         * create_document_record()
         */
        $onboarding = Onboarding::find($this->id);
        $path = "mobile/onboarding/$onboarding->id";
        $file_name = $file['file_name'];
        
        $upload_result = Storage::putFileAs($path, $file['file'], $file_name);
        if ($upload_result) {
            $public_url = Storage::url($upload_result);
            $record = $this->create_record($file, $path, $public_url);

            $this->update_result(true, [
                'public_url' => $public_url,
                'document' => $record,
            ], []);
        } else {
            $this->update_result(true, [], [
                'Upload failed for some reason.',
                'error' => $upload_result,
            ]);
        }
    }


    /**
     * Store document record in the db.
     */
    private function create_record($file, $path, $public_url)
    {
        $document = new OnboardingDocuments([
            'name' => $file['file_name'],
            'path' => $path,
            'size' => $file['size'],
            'public_url' => $public_url,
        ]);
        $onboarding = Onboarding::find($this->id);
        $onboarding->documents()->save($document);
        return $document;
    }

    private function update_result(Bool $success, Array $data, Array $errors)
    {
        $this->result['success'] = $success;
        $this->result['data'] = array_merge($this->result['data'], $data);
        $this->result['errors'] = array_merge($this->result['errors'], $errors);
    }
}
