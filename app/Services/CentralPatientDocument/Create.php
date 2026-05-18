<?php

namespace App\Services\CentralPatientDocument;

use App\Models\Central\CentralPatient;
use App\Models\Central\CentralPatientDocument;
use App\Services\Service;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Create extends Service
{
    private $profile_id;

    public function __construct($profile_id, Request $request)
    {
        parent::__construct($request);
        $this->profile_id = $profile_id;
    }

    /**
     * Main execute function.
     * check_size()
     * upload_file()
     */
    public function execute()
    {
        $this->upload_file($this->request);
        return parent::execute($this->request);
    }

    private function upload_file($request)
    {
        $file = $request->file('file');
        $file_type = $request->file('file')->extension();
        $path = "central_patients/$this->profile_id/" . Carbon::now()->timestamp;
        $file_name = $request->file_name;
        $upload_result = Storage::putFileAs($path, $file, $file_name);
        if ($upload_result) {
            $public_url = Storage::url($upload_result);
            $record = $this->create_record($request, $path, $public_url);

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
    private function create_record($request, $path, $public_url)
    {
        $document = new CentralPatientDocument([
            'name' => $request->file_name,
            'path' => $path,
            'comment' => $request->comment,
            'size' => $request->size,
            'public_url' => $public_url,
        ]);
        $profile = CentralPatient::find($this->profile_id);
        $profile->documents()->save($document);
        return $document;
    }

    private function update_result(Bool $success, Array $data, Array $errors)
    {
        $this->result['success'] = $success;
        $this->result['data'] = array_merge($this->result['data'], $data);
        $this->result['errors'] = array_merge($this->result['errors'], $errors);
    }
}