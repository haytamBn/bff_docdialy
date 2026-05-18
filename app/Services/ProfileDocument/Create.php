<?php

namespace App\Services\ProfileDocument;

use App\Models\Central\Cabinet;
use App\Models\Central\CentralDoctor;
use App\Models\Central\Offer;
use App\Models\Central\Speciality;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\Profile;
use App\ProfileDocument;
use App\Services\Service;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Create extends Service
{
    private $profile_id;

    private $offerID;
    private $packID;


    public function __construct($profile_id, $user_id, Request $request)
    {
        parent::__construct($request);
        $this->profile_id = $profile_id;
        $this->user_id = $user_id;
        $this->packID = 0;
        $this->offerID = 0;
    }

    /**
     * Main execute function.
     * check_size()
     * upload_file()
     */
    public function execute()
    {
        $checked = check_size($this->request->size);
        if ($checked['can_uploaded'] === true) {
            $this->packID = $checked['packID'];
            $this->offerID = $checked['offerID'];
            $this->upload_file($this->request);
        } else {

            $this->result['success'] = false;
            $this->result['data'] = array_merge($this->result['data'], []);
            $this->result['errors'] = 'Couldnt Upload the file, size limit reached.';
        }
        return parent::execute($this->request);
    }

    private function upload_file($request)
    {
        $file = $request->file('file');
        $file_type = $request->file('file')->extension();
        $cabinet_id = tenant('id');
        $path = "$cabinet_id/$this->profile_id/profiles/" . Carbon::now()->timestamp;
        $doctor = User::with('specialities')->find($this->user_id);
        if($doctor && $doctor->specialities){
            $cabinet = Cabinet::with('city.country')->where('tenant_id', tenant('id'))->first();
            $slug = "";
            $specialitiesName = $doctor->specialities->take(3)->map(function ($s) {
                return Speciality::find($s->speciality_id)->name_fr ?? null;
            })->filter()->toArray();
            $slug = count($specialitiesName)
                ? Str::slug(implode(" ", $specialitiesName), '-')
                : $slug;
            $lang = $request->header('lang', 'fr');
            $slug = $cabinet && $cabinet->city && $cabinet->city->country && $cabinet->city->country->name ? $slug . "-" . getCountryFullName($lang, $cabinet->city->country->name) : $slug;
            $slug = $cabinet->city->name ? $slug . "-" . $cabinet->city->name : $slug;
            $slug = $slug . "-" . Str::slug($doctor->name, '-') . '-' . rand(10000, 99999);
            $request->file_name = $slug;
        }

        $file_name = $request->file_name;
        $upload_result = Storage::putFileAs($path, $file, $file_name);
        if ($upload_result) {
            $public_url = Storage::url($upload_result);
            $record = $this->create_record($request, $path, $public_url, $file_type);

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
    private function create_record($request, $path, $public_url, $file_type)
    {
        $type = 'video';
        if ($file_type == 'png' || $file_type == 'jpeg' || $file_type == 'jpg') {
            $type = 'image';
        }
        $document = new ProfileDocument([
            'name' => $request->file_name,
            'path' => $path,
            'comment' => $request->comment,
            'size' => $request->size,
            'type' => $type,
            'public_url' => $public_url,
        ]);
        $profile = Profile::find($this->profile_id);
        $profile->documents()->save($document);

        if ($this->offerID !== 0) {
            $subscription = Subscription::find($this->offerID);
            $subscription->storage_size += $request->size;
            $subscription->save();
        } else {
            if ($this->packID !== 0) {
                $subscriptionPack = SubscriptionPack::find($this->packID);
                $subscriptionPack->pack_limit += $request->size;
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