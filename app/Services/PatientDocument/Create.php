<?php

namespace App\Services\PatientDocument;

use App\Models\Central\Cabinet;
use App\Models\Central\Offer;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\Patient;
use App\PatientDocument;
use App\Services\Service;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Create extends Service
{
    private $patient_id;

    private $offerID;
    private $packID;

    private $index;

    public function __construct($patient_id, Request $request, $index)
    {
        parent::__construct($request);
        $this->patient_id = $patient_id;
        $this->packID = 0;
        $this->offerID = 0;
        $this->index = $index;

    }

    /**
     * Main execute function.
     * check_size()
     * upload_file()
     */
    public function execute()
    {
        $checked = check_size($this->request['documents_size_' . $this->index]);
        if ($checked['can_uploaded'] === true) {
            $this->packID = $checked['packID'];
            $this->offerID = $checked['offerID'];
            $this->upload_file($this->request);
        } else {

            $this->result['success'] = false;
            $this->result['data'] = array_merge($this->result['data'], []);
            $this->result['errors'] = 'Couldnt Upload the file, size limit reached.';
        }
        /*
        if ($this->check_size($this->request->size))
        {
            $this->upload_file($this->request);
        } else {

            $this->result['success'] = false;
            $this->result['data'] = array_merge($this->result['data'], []);
            $this->result['errors'] = 'Couldnt Upload the file, size limit reached.';
        }*/

        return parent::execute($this->request);
    }

    private function upload_file($request)
    {
        /**
         * upload file using Storage::put()
         * create_document_record()
         */
        $file = $request->file('documents_file_' . $this->index);
        $cabinet_id = tenant('id');
        $path = "$cabinet_id/$this->patient_id/patients" . Carbon::now()->timestamp;
        $file_name = $request['documents_file_name_' . $this->index];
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
        $document = new PatientDocument([
            'name' => $request['documents_file_name_' . $this->index],
            'path' => $path,
            'comment' => $request->comment,
            'size' => $request['documents_size_' . $this->index],
            'public_url' => $public_url,
        ]);
        $patient = Patient::find($this->patient_id);
        $patient->documents()->save($document);

        if ($this->offerID !== 0) {
            $subscription = Subscription::find($this->offerID);
            $subscription->storage_size += $request['documents_size_' . $this->index];
            $subscription->save();
        } else {
            if ($this->packID !== 0) {
                $subscriptionPack = SubscriptionPack::find($this->packID);
                $subscriptionPack->pack_limit += $request['documents_size_' . $this->index];
                $subscriptionPack->save();
            }
        }
        return $document;
    }

    private function update_result(bool $success, array $data, array $errors)
    {
        $this->result['success'] = $success;
        $this->result['data'] = array_merge($this->result['data'], $data);
        $this->result['errors'] = array_merge($this->result['errors'], $errors);
    }

    private function check_size($size)
    {

        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);


        $pack_limit = 0;
        //$consumption=isa_convert_bytes_to_specified($size,'G',10);
        $consumption = $size;
        $current_timestamp = Carbon::now()->timestamp;

        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
            ['start_date', '<', $current_timestamp],
            ['end_date', '>', $current_timestamp],
        ]);
        $consumption += $subscription->storage_size;
        $offer = Offer::find($subscription->offer_id);
        $pack_limit += $offer->storage_size;


        if (isa_convert_bytes_to_specified($consumption, 'G', 10) <= $pack_limit) {
            $this->offerID = $subscription->id;
            return true;
        } else {
            $subscriptionPacks = SubscriptionPack::where([
                ['isActive', 1],
                ['cabinet_id', $cabinet->id],
            ])->get();

            foreach ($subscriptionPacks as $subscriptionPack) {
                if ($subscriptionPack->pack->packObject->object === 'STORAGE') {
                    $consumption += $subscriptionPack->pack_limit;
                    $pack_limit += $subscriptionPack->pack->pack_limit;
                    if ($pack_limit >= isa_convert_bytes_to_specified($consumption, 'G', 10)) {
                        $this->packID = $subscriptionPack->id;
                        return true;
                    } else {
                        return false;
                    }
                }
            }
            return false;

        }
        return false;
    }
}