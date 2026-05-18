<?php

namespace App\Services\BlogsDocuments;

use App\Models\Central\Blog;
use App\Models\Central\BlogsDocuments;
use App\Services\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Create extends Service
{
    private $id;
    private $index;


    public function __construct(Request $request, $id)
    {
        parent::__construct($request);
        $this->id = $id;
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
        /**
         * upload file using Storage::put()
         * create_document_record()
         */
        $file = $request->file('file');
        $blog = Blog::find($this->id);
        $path = "blog/$blog->id";
        $file_name = $request['file_name'];
        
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
        $document = new BlogsDocuments([
            'name' => $request['file_name'],
            'path' => $path,
            'comment' => $request->comment,
            'size' => $request['size'],
            'public_url' => $public_url,
        ]);
        $blog = Blog::find($this->id);
        $blog->documents()->save($document);
        return $document;
    }

    private function update_result(Bool $success, Array $data, Array $errors)
    {
        $this->result['success'] = $success;
        $this->result['data'] = array_merge($this->result['data'], $data);
        $this->result['errors'] = array_merge($this->result['errors'], $errors);
    }
}
