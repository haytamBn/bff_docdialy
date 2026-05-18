<?php

namespace App\Http\Middleware;

use Closure;

// use App\Models\Central\Subscription;
// use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CheckOfferSubscription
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
        // $tenantID = tenancy()->getTenant('id');
        // $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);



        // $current_timestamp = Carbon::now()->timestamp;

        // $subscription = Subscription::firstWhere([
        //     ['isActive', 1],
        //     ['cabinet_id', $cabinet->id],
        //     ['start_date', '<', $current_timestamp],
        //     ['end_date', '>', $current_timestamp],
        // ]);

        // if ($subscription) {
        return $next($request);
        // }

        // return ResponseBuilder::asSuccess()->withMessage('no_subscription')->build();
    }
}
