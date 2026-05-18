<?php

namespace App\Services\ConsultationDocument;

use App\Consultation;
use App\ConsultationDocument;
use App\Models\Central\Cabinet;
use App\Models\Central\Offer;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\Services\Service;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Create extends Service
{
    private $consultation_id;

    private $offerID;
    private $packID;

    private $index;


    public function __construct($consultation_id, Request $request, $index)
    {
        parent::__construct($request);
        $this->consultation_id = $consultation_id;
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
        /*if ($this->check_size($this->request->size))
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
        $consultation = Consultation::find($this->consultation_id);
        $path = "$cabinet_id/$consultation->patient_id/consultations/$this->consultation_id" . Carbon::now()->timestamp;
        $file_name = $request['documents_file_name_' . $this->index];
        // $file_name = $this->validate_file_name($request->file_name);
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
        $document = new ConsultationDocument([
            'name' => $request['documents_file_name_' . $this->index],
            'path' => $path,
            'comment' => $request->comment,
            'size' => $request['documents_size_' . $this->index],
            'public_url' => $public_url,
        ]);
        $consultation = Consultation::find($this->consultation_id);
        $consultation->documents()->save($document);

        /*     if($this->offerID!=0){
                 $subcription=Subscription::find($this->offerID);
                 $subcription->storage_size=$subcription->storage_size+isa_convert_bytes_to_specified($request->size,'G',10);

                 $subcription->save();
             }else{
                 if($this->packID!=0){
                     $subscriptionPack=SubscriptionPack::find($this->packID);
                     $subscriptionPack->pack_limit=$subscriptionPack->pack_limit+isa_convert_bytes_to_specified($request->size,'G',10);
                     $subscriptionPack->save();
                 }
             }*/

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
        $consumption = isa_convert_bytes_to_specified($size, 'G', 10);
        $current_timestamp = Carbon::now()->timestamp;

        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
            ['start_date', '<', $current_timestamp],
            ['end_date', '>', $current_timestamp],
        ]);
        $consumption = $consumption + $subscription->storage_size;
        $offer = Offer::find($subscription->offer_id);
        $pack_limit = $pack_limit + $offer->storage_size;


        if ($consumption <= $pack_limit) {
            $this->offerID = $subscription->id;
            return true;
        } else {
            $subscriptionPacks = SubscriptionPack::where([
                ['isActive', 1],
                ['cabinet_id', $cabinet->id],
            ])->get();

            foreach ($subscriptionPacks as $subscriptionPack) {
                if ($subscriptionPack->pack->packObject->object == 'STORAGE') {
                    $consumption = $consumption + $subscriptionPack->pack_limit;
                    $pack_limit = $pack_limit + $subscriptionPack->pack->pack_limit;
                    if ($pack_limit >= $consumption) {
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

    /**
     * Validate if the name exists already and update it.
     * TODO: Fix me.
     */
    private function validate_file_name($file_name, $modifier = 1)
    {
        $document = ConsultationDocument::firstWhere('name', $file_name);

        if ($document) {
            $new_name = "{$file_name} - {$modifier}";
            $new_name_document = ConsultationDocument::firstWhere('name', $new_name);

            if ($new_name_document) {
                return $this->validate_file_name($file_name, $modifier + 1);
            } else {
                return $new_name;
            }
        } else {
            return $file_name;
        }
    }
}
