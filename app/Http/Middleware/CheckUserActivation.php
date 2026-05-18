<?php

namespace App\Http\Middleware;

use Auth;
use Carbon\Carbon;
use Closure;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CheckUserActivation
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

        if(\Auth::user()->hasRole('ADMIN')){
            return $next($request);
        }

        if(!\Auth::user()->active){
            return ResponseBuilder::asError(403)->withMessage('user_is_inactive')->build();
        }

        $startDate = Carbon::createFromFormat('Y-m-d',\Auth::user()->active_from);
        $endDate = Carbon::createFromFormat('Y-m-d',\Auth::user()->active_to);
        $checkDate = Carbon::now()->between($startDate,$endDate);
        if(!$checkDate){
            return ResponseBuilder::asError(403)->withMessage('user_activation_expired')->build();

        }

        $starttime = Carbon::createFromFormat('H:i:s',\Auth::user()->access_from);
        $endtime = Carbon::createFromFormat('H:i:s',\Auth::user()->access_to);

        $timezone = env('APP_TIMEZONE') ? env('APP_TIMEZONE') : '1';
        $checkTime = Carbon::now()->addHours($timezone)->between($starttime,$endtime);
        // dd($checkTime);


        if(!$checkTime){
            return ResponseBuilder::asError(403)->withMessage('user_out_of_daily_access')->build();
        }

        return $next($request);
    }
}
