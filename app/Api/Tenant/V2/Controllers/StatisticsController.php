<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\BookingActivityCount;
use App\Models\Central\Cabinet;
use App\Models\Central\CentralDoctor;
use App\Models\Central\Subscription;
use App\Models\Central\Vote;
use App\OnlineAppointment;
use Auth;
use Carbon\Carbon;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;


class StatisticsController extends Controller
{
    /**
     *
     * @OA\Get(
     *   path="/api/tenant/doctors/count/nlineappointments",
     *   summary="Get totlat Online appointments doctor",
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     *
     */
    public function countOnlineAppointments()
    {
        $appointments = OnlineAppointment::count();
        
        return ResponseBuilder::asSuccess(200)->withData([
            'total' => $appointments
        ])->build();
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/doctors/count/coments",
     *   summary="Get totlat comments doctor",
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     *
     */
    public function countComments()
    {
        $user = Auth::user();
        $tenantId = tenant('id');
        $countVote = 0;

        if ($user->isDoctor) {
            $doctor = CentralDoctor::where([
                ['tenant_doctor_id', $user->id],
                ['tenant_id', $tenantId],
            ])->first();

            if ($doctor && $doctor->votes) {
                $countVote = $doctor->votes->count();
            }
        } else {
            if ($user->parents) {
                $parentsIds = $user->parents->pluck('id')->toArray();
                $doctorsIds = CentralDoctor::whereIn('tenant_doctor_id', $parentsIds)
                    ->where('tenant_id', $tenantId)
                    ->pluck('id')
                    ->toArray();
                $countVote = Vote::whereIn('central_doctor_id', $doctorsIds)->count();
            }
        }

        return ResponseBuilder::asSuccess(200)->withData([
            'total' => $countVote
        ])->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/doctors/count/sms",
     *   summary="Get totlat sms doctor",
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     *
     */
    public function countSms()
    {
        $user = Auth::user();
        $tenantId = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
        $total=0;
        if($cabinet){
            $current_timestamp = Carbon::now()->timestamp;
            $subscription = Subscription::firstWhere([
                ['isActive', 1],
                ['cabinet_id', $cabinet->id],
                ['start_date', '<', $current_timestamp],
                ['end_date', '>', $current_timestamp],
            ]);
            $total=$subscription ? $subscription->nbr_sms_booking : 0;
        }

        //$total = SentSmsHistory::where('doctor_id', $user->id)->count();

        return ResponseBuilder::asSuccess(200)->withData([
            'total' => $total
        ])->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/doctors/count/profile-visits",
     *   summary="Get totat profile visits",
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     *
     */
    public function profileVisits(): \Symfony\Component\HttpFoundation\Response
    {
        $user_id = Auth::user()->id;

        $total = BookingActivityCount::whereHas('doctor', function ($query) use ($user_id) {
            $query->where('tenant_doctor_id', $user_id);
        })->where("parameter", "VISIT_DOCTOR_PAGE")
            ->sum('count') ?? 0;

        return ResponseBuilder::asSuccess(200)->withData([
            'total' => $total
        ])->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/doctors/count/phone-calls",
     *   summary="Get totat phone calls",
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     *
     */
    public function phoneCalls(): \Symfony\Component\HttpFoundation\Response
    {
        $user_id = Auth::user()->id;

        $total = BookingActivityCount::whereHas('doctor', function ($query) use ($user_id) {
            $query->where('tenant_doctor_id', $user_id);
        })->where("parameter", "CLICK_PHONE_BUTTON")
            ->sum('count') ?? 0;

        return ResponseBuilder::asSuccess(200)->withData([
            'total' => $total
        ])->build();
    }
}
