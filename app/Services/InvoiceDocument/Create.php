<?php

namespace App\Services\InvoiceDocument;

use App\Models\Central\Invoice;
use App\Models\Central\InvoicesDocuments;
use App\Services\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Create extends Service
{
    private $invoice_id;
    private $index;


    public function __construct($invoice_id, Request $request, $index)
    {
        parent::__construct($request);
        $this->invoice_id = $invoice_id;
        $this->index = $index;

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
        $file = $request->file('documents_file_'. $this->index);
        $invoice = Invoice::find($this->invoice_id);
        $path = "invoices/$invoice->cabinet_id/invoice/$this->invoice_id";
        $file_name = $request['documents_file_name_'. $this->index];
        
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
        $document = new InvoicesDocuments([
            'name' => $request['documents_file_name_'. $this->index],
            'path' => $path,
            'comment' => $request->comment,
            'size' => $request['documents_size_'. $this->index],
            'public_url' => $public_url,
        ]);
        $invoice = Invoice::find($this->invoice_id);
        $invoice->documents()->save($document);
        return $document;
    }

    private function update_result(Bool $success, Array $data, Array $errors)
    {
        $this->result['success'] = $success;
        $this->result['data'] = array_merge($this->result['data'], $data);
        $this->result['errors'] = array_merge($this->result['errors'], $errors);
    }
}
