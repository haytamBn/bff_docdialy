<?php

namespace App\Services\CentralPatientMedicalDocument;

use App\Models\Central\CentralPatient;
use App\Models\Central\CentralPatientDocument;
use App\Models\Central\CentralPatientPackUsage;
use App\Models\Central\MedicalDocumentCategory;
use App\Services\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class Create extends Service
{
    private $user_id;
    private $final_name;
    private $central_patient_pack_usage_id;
    private $storage_size;
    private $document;
    private $medical_document_category_key;
    private $file_already_uploaded;

    public function __construct(
        $user_id,
        $document,
        $final_name,
        Request $request,
        $medical_document_category_key = null,
        $file_already_uploaded = false
    ) {
        parent::__construct($request);
        $this->user_id = $user_id;
        $this->final_name = $final_name;
        $this->document = $document;
        $this->central_patient_pack_usage_id = 0;
        $this->storage_size = 0;
        $this->medical_document_category_key = $medical_document_category_key;
        $this->file_already_uploaded = $file_already_uploaded;
    }

    /**
     * Main execute function.
     * check_size()
     * upload_file()
     */
    public function execute()
    {
        $central_patient = CentralPatient::find($this->user_id);
        if (!$central_patient) {
            $this->result['success'] = false;
            $this->result['data'] = array_merge($this->result['data'], []);
            $this->result['errors'] = "Couldn't Upload the file, size limit reached.";
            return parent::execute($this->request);
        }

        $can_upload = $this->check_size($this->document['size'], $central_patient);
        if ($can_upload) {
            $this->upload_file($this->request, $central_patient);
        } else {
            $this->result['success'] = false;
            $this->result['data'] = array_merge($this->result['data'], []);
            $this->result['errors'] = "Couldn't Upload the file, size limit reached.";
        }
        return parent::execute($this->request);
    }

    private function check_size($size, $central_patient): bool
    {
        $default_limit = config('packs.default_patient_storage.limit', 0.09765625);
        $pack_limit = $default_limit;
        $consumption = $central_patient->storage_size + $size;

        if (isa_convert_bytes_to_specified_v2($consumption, 'G', 10) <= $pack_limit) {
            $this->storage_size = 1;
            return true;
        }

        $central_pack_usages = $central_patient->packUsages()
            ->with(['centralPatientPack.packObject'])
            ->where('is_active', true)
            ->get();

        foreach ($central_pack_usages as $usage) {
            $pack = $usage->centralPatientPack;
            if ($pack && $pack->packObject && $pack->packObject->object === 'STORAGE') {
                $consumption += $usage->pack_limit;
                $pack_limit += $pack->pack_limit;

                if ($pack_limit >= isa_convert_bytes_to_specified_v2($consumption, 'G', 10)) {
                    $this->central_patient_pack_usage_id = $usage->id;
                    return true;
                }
            }
        }
        Log::channel('storage')->debug('Checking storage usage for central patient.', [
            'central_patient_id' => $central_patient->id ?? null,
            'consumption' => isa_convert_bytes_to_specified_v2($consumption, 'G', 10),
            'limit' => $pack_limit,
            'timestamp' => now()->toDateTimeString(),
        ]);
        return false;
    }

    private function upload_file($request, $central_patient)
    {
        $file_name = $this->final_name;
        if ($this->file_already_uploaded) {
            $source_path = $this->document['path'];
            $path = "central-patients/$this->user_id/medical-documents/" . now()->timestamp;

            if (!Storage::disk('scaleway')->exists($source_path . '/' . $this->document['name'])) {
                return false;
            }
            $this->document['mime_type'] = Storage::disk('scaleway')->mimeType($source_path . '/' . $this->document['name']);
            $upload_result = Storage::disk('scaleway')->copy($source_path . '/' . $this->document['name'],
                $path . '/' . $file_name);
        } else {
            $file = $this->document['file'];
            $path = "central-patients/$this->user_id/medical-documents/" . now()->timestamp;

            $upload_result = Storage::putFileAs($path, $file, $file_name);
        }
        if ($upload_result) {
            $public_url = Storage::url($upload_result);
            $record = $this->create_record($request, $path, $public_url, $central_patient,
                $this->medical_document_category_key);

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
    private function create_record($request, $path, $public_url, $central_patient, $medical_document_category_key)
    {
        if ($medical_document_category_key) {
            $category_key = $medical_document_category_key ?? 'parapharmacy_medicines';
            $category = MedicalDocumentCategory::where('key', $category_key)->first();
        } else {
            $category_id = $request->medical_document_category_id ?? 1;
            $category = MedicalDocumentCategory::find($category_id);
        }
        $document = new CentralPatientDocument();
        $document->name = $this->final_name;
        $document->path = $path;
        $document->comment = $request->comment ?? null;
        $document->mime_type = $this->document['mime_type'] ?? null;
        $document->public_url = $public_url;
        $document->size = $this->document['size'] ?? null;
        $document->type = 'medical_document';
        $document->central_patient_id = $this->user_id;
        $document->medical_document_category_id = $category->id;
        $document->save();
        if ($this->storage_size !== 0) {
            $central_patient->storage_size += $document->size;
            $central_patient->save();
        } elseif ($this->central_patient_pack_usage_id !== 0) {
            $central_patient_pack_usage = CentralPatientPackUsage::find($this->central_patient_pack_usage_id);
            $central_patient_pack_usage->pack_limit += $document->size;
            $central_patient_pack_usage->save();
        }
        return $document;
    }

    private function update_result(bool $success, array $data, array $errors)
    {
        $this->result['success'] = $success;
        $this->result['data'] = array_merge($this->result['data'], $data);
        $this->result['errors'] = array_merge($this->result['errors'], $errors);
    }
}