<?php

namespace App\Http\Middleware;

use App\Models\Central\Cabinet;
use App\Models\Central\Offer;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use Carbon\Carbon;
use Closure;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CheckConsumptionPatients
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $cabinet=Cabinet::firstWhere('tenant_id', tenant('id'));
        $pack_limit=0;
        $consumption=0;
        $current_timestamp = Carbon::now()->timestamp;
        $subscription=Subscription::firstWhere([
            ['isActive',1],
            ['cabinet_id',$cabinet->id],
            ['start_date','<',$current_timestamp],
            ['end_date','>',$current_timestamp],
        ]);
        $consumption += $subscription->nbr_patients;
        $offer=Offer::find($subscription->offer_id);
        $pack_limit += $offer->nbr_patients;
        $subscriptionPacks=SubscriptionPack::where([
            ['isActive',1],
            ['cabinet_id',$cabinet->id],
        ])->get();
        foreach ($subscriptionPacks as $subscriptionPack){
            if($subscriptionPack->pack->packObject->object === 'PATIENT'){
                $consumption += $subscriptionPack->pack_limit;
                $pack_limit += $subscriptionPack->pack->pack_limit;
            }
        }
        if($pack_limit > $consumption){
            return $next($request);
        }

        return ResponseBuilder::asError(403)->withMessage('exceeding_insertions_limit_authorized_patients')->build();
        //return ResponseBuilder::asError(403)->withMessage('you have exceeded the limit  authorized patients insertions')->build();
    }
}
