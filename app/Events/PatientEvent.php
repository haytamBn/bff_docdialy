<?php

namespace App\Events;

use App\Models\Central\Cabinet;
use App\Models\Central\Offer;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\Patient;
use Carbon\Carbon;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PatientEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**

     * Get the channels the event should broadcast on.

     *

     * @return \Illuminate\Broadcasting\Channel|array

     */

    public function PatientCreated(Patient $patient)
    {
        $tenantID=tenancy()->getTenant('id');
        $cabinet=Cabinet::firstWhere('tenant_id', $tenantID);


        $pack_limit=0;
        $consumption=0;
        $current_timestamp = Carbon::now()->timestamp;

        $subscription=Subscription::firstWhere([
            ['isActive',1],
            ['cabinet_id',$cabinet->id],
            ['start_date','<',$current_timestamp],
            ['end_date','>',$current_timestamp],
        ]);

        $consumption=$consumption+$subscription->nbr_patients;
        $offer=Offer::find($subscription->offer_id);
        $pack_limit=$pack_limit+$offer->nbr_patients;


        if($offer->nbr_patients > $subscription->nbr_patients){
            $subscription->nbr_patients=$subscription->nbr_patients+1;
            $subscription->save();
        }else{
            $subscriptionPacks=SubscriptionPack::where([
                ['isActive',1],
                ['cabinet_id',$cabinet->id],
            ])->orderBy('id')->get();
            foreach ($subscriptionPacks as $subscriptionPack){
                if($subscriptionPack->pack->packObject->object=='PATIENT'){

                    if($subscriptionPack->pack_limit<$subscriptionPack->pack->pack_limit){

                        $subscriptionPack->pack_limit=$subscriptionPack->pack_limit+1;
                        $subscriptionPack->save();
                        return true;
                    }
                }
            }
        }



    }
}
