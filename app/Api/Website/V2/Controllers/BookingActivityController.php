<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\BookingActivity;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

/**
 * Class BookingActivityController
 * @package App\Api\Website\V2\Controllers
 * @OA\Tag(
 *     name="Booking Activity Controller",
 *     description="API Endpoints of BookingActivityController"
 * )
 */
class BookingActivityController extends Controller
{
    /**
     *
     * @OA\Post(
     *   path="/api/webiste/booking-activities",
     *   summary="Add booking activity",
     *   tags={"Website"},
     *
     *  @OA\RequestBody(
     *         required=true,
     *         description="booking activity object",
     *         @OA\JsonContent(ref="#/components/schemas/BookingActivityRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function store(Request $request)
    {
        $patient = Auth::guard('website-api')->user();

        $rules = [
            'central_doctor_id' => 'nullable|exists:central_doctors,id',
            'parameter' => 'required|string|in:VISIT_LANDING_PAGE,VISIT_DOCTOR_PAGE,CLICK_PHONE_BUTTON',
            'value' => 'nullable|string',
            'ip_address' => 'nullable|ip',
            'location_country' => 'nullable|string',
            'location_city' => 'nullable|string',
            'ip_address_data' => 'nullable|json',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $request['central_patient_id'] = $patient->id ?? null;

        $bookingActivityExists = BookingActivity::where('parameter', $request->parameter)->where('ip_address', $request->ip_address)
            ->where('central_doctor_id', $request->central_doctor_id)->where('central_patient_id', $request->central_patient_id);

        if (!$bookingActivityExists->exists()) {
            $booking_activity = new BookingActivity();
            $booking_activity->central_doctor_id = $request->central_doctor_id;
            $booking_activity->central_patient_id = $request->central_patient_id;
            $booking_activity->parameter = $request->parameter;
            $booking_activity->value = $request->value;
            $booking_activity->ip_address = $request->ip_address;
            $booking_activity->location_country = $request->location_country;
            $booking_activity->location_city = $request->location_city;
            $booking_activity->ip_address_data = $request->ip_address_data;

            if ($booking_activity->save()) {
                $data = $booking_activity->toArray();
                return ResponseBuilder::success($data);
            } else {
                return ResponseBuilder::error(500);
            }
        }

        return ResponseBuilder::success();
    }
}
