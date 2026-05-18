<?php

namespace App\Services\ProfilePictureDocument;

use App\Models\Central\Cabinet;
use App\Models\Central\Subscription;
use App\Services\Service;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Destroy extends Service
{
    private $document;

    public function __construct($user_id, $avatar_path, $size, Request $request)
    {
        parent::__construct($request);
        $this->user_id = $user_id;
        $this->avatar_path = $avatar_path;
        $this->size = $size;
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
        $success = Storage::delete($this->avatar_path);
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
        $avatar_path=$this->avatar_path;
        $size=$this->size;
        $user = User::find($this->user_id);
        $user->avatar_path = null;
        $success = $user->save();
        if($success){
            $tenantID=tenancy()->getTenant('id');
            $cabinet=Cabinet::firstWhere('tenant_id', $tenantID);
            $current_timestamp = Carbon::now()->timestamp;
            $subscription=Subscription::firstWhere([
                ['isActive',1],
                ['cabinet_id',$cabinet->id],
                ['start_date','<',$current_timestamp],
                ['end_date','>',$current_timestamp],
            ]);
            if($subscription->storage_size>0){
                $subscription->storage_size -= $size;
                $subscription->save();
            }

        }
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
