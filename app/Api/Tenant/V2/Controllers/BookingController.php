<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Booking;
use App\Http\Controllers\Controller;
use App\Models\Central\ScheduledSMS;
use App\SentSmsHistory;
use App\User;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class BookingController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:setting-list|setting-create|setting-edit|setting-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:setting-create', ['only' => ['store']]);
        $this->middleware('permission:setting-edit', ['only' => ['update']]);
        $this->middleware('permission:setting-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/booking",
     *   summary="list bookings for connected doctor",
     *   tags={"BOOKING"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="doctor id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index($id, Request $request)
    {
        $user = User::find($id);
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'day');
        $order = $request->query('order', 'asc');

        $bookings = Booking::orderByRaw("CASE day
                            WHEN 'monday' THEN 1
                            WHEN 'tuesday' THEN 2
                            WHEN 'wednesday' THEN 3
                            WHEN 'thursday' THEN 4
                            WHEN 'friday' THEN 5
                            WHEN 'saturday' THEN 6
                            WHEN 'sunday' THEN 7
                            END")->where([
            ['doctor_id', $id],
        ]);

        $listBookings= $bookings->paginate($offset, ['*'], 'page', $page);
        foreach ($listBookings as $key => $listBooking) {
            $listBookings[$key] = $this->toArray($listBooking);
        }
        $data = array_merge($listBookings->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/sms_history",
     *   summary="This API allows you to view the history of SMS messages sent from your application for connected doctor",
     *   tags={"SMS"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function getSentSMSHistory(Request $request)
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'sending_date');
        $order = $request->query('order', 'desc');

        $sentSmsHistories = SentSmsHistory::where([
                    ['doctor_id', $user->id],
                ])->get();
        $scheduledSMS = ScheduledSMS::where([
                    ['isSent',true],
                    ['tenant_id',tenant('id')]
                ])->get();
        $listSentSmsHistories = [];
        foreach ($sentSmsHistories as $sentSmsHistory) {
            $listSentSmsHistories[] = $this->sentSmsHistoryToArray($sentSmsHistory);
        }
        foreach ($scheduledSMS as $sm) {
            $listSentSmsHistories[] = $this->remindersmsToArray($sm);
        }

        $combinedList = collect($listSentSmsHistories)->sortBy($order_by, SORT_REGULAR, $order === 'desc');

        $list = $this->paginate($combinedList, $offset, $page);
        $data = array_merge($list->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/config/booking",
     *   summary="Add booking",
     *   tags={"BOOKING"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="booking object",
     *         @OA\JsonContent(ref="#/components/schemas/BookingRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function store(Request $request)
    {
        $user = User::find($request->doctor_id);
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $doctorId = $user->id;
        $rules = [
            'start_time' => 'required|integer',
            'end_time' => 'required|integer',
            'day' => [
                'required',
                'string',
                'in:sunday,monday,tuesday,wednesday,thursday,friday,saturday',
                Rule::unique('bookings')->where(function ($query) use ($doctorId) {
                    return $query->where('doctor_id', $doctorId);
                })
            ]
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $request['doctor_id'] = $doctorId;
        $booking = Booking::create($request->all());
        if ($booking->save()) {
            return ResponseBuilder::asSuccess(200)->withData($booking->toArray())->build();
        }
        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_saving_the_booking.')->build();
    }

    /**
     *
     * @OA\Put( path="/api/tenant/config/booking/{id}",
     *   summary="update booking",
     *   tags={"BOOKING"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="booking id"
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Booking object",
     *         @OA\JsonContent(ref="#/components/schemas/BookingRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function update($id, Request $request)
    {
        $user = User::find($request->doctor_id);
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $doctorId = $user->id;
        $rules = [
            'start_time' => 'integer',
            'end_time' => 'integer',
            'day' => [
                'required',
                'string',
                'in:sunday,monday,tuesday,wednesday,thursday,friday,saturday',
                Rule::unique('bookings')->where(function ($query) use ($doctorId) {
                    return $query->where('doctor_id', $doctorId);
                })->ignore($id)
            ]
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }


        $booking = Booking::firstWhere([
            ['id', $id],
            ['doctor_id', $doctorId]
        ]);
        if (!$booking) {
            return ResponseBuilder::asError(404)->withMessage('booking_not_found')->build();
        }

        $booking->update($request->all());

        if ($booking->save()) {
            return ResponseBuilder::asSuccess(200)->withData($this->toArray($booking))->build();
        }
        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_saving_the_booking.')->build();
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/tenant/config/booking/{id}",
     *   summary="delete booking",
     *   tags={"BOOKING"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="booking id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function destroy($id)
    {
        $booking = Booking::find($id);
        if (!$booking) {
            return ResponseBuilder::asError(404)->withMessage('booking_not_found')->build();
        }

        if ($booking->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('booking_deleted_successfully')->build();
        }
        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_deleting_the_booking.')->build();
    }

    /**
     * Booking toArray.
     */
    public function toArray($booking): array
    {
        $result = [
            'id' => $booking->id,
            'doctor_id' => $booking->doctor_id,
            'day' => $booking->day,
            'start_time' => $booking->start_time,
            'end_time' => $booking->end_time,
        ];

        return $result;
    }


    /**
     * SentSmsHistory toArray.
     */
    public function sentSmsHistoryToArray($sentSmsHistory): array
    {
        return array(
            'id' => 'T'.$sentSmsHistory->id,
            'type_sms' => $this->typeSMS($sentSmsHistory),
            'message' => $sentSmsHistory->message,
            'patient_tel' => $sentSmsHistory->patient_tel,
            'sending_date' => $sentSmsHistory->created_at->timestamp,
        );

    }


    /**
     * Formatted SMS Type.
     */
    public function typeSMS($sentSmsHistory): string
    {
        switch ($sentSmsHistory->type_sms){
            case "planned" :
                $sentSmsHistory->type_sms="appointment_confirmation_sms";
                $sentSmsHistory->save();
                break;

            case "appointment_confirmation_sms":
            case "appointment_cancellation_sms" :
            case "appointment_modification_sms" :
            case "appointment_reminder_sms" :

                break;

            case "canceled" :
                $sentSmsHistory->type_sms="appointment_cancellation_sms";
                $sentSmsHistory->save();
                break;

            default :
                $sentSmsHistory->type_sms="appointment_confirmation_sms";
                $sentSmsHistory->save();
        }

        return $sentSmsHistory->type_sms;

    }


    /**
     * SentSmsHistory toArray.
     */
    public function remindersmsToArray(ScheduledSMS $scheduledSMS): array
    {
        return [
            'id' => 'C'.$scheduledSMS->id,
            'type_sms' => 'appointment_reminder_sms',
            'message' => $scheduledSMS->formatted_message,
            'patient_tel' => $scheduledSMS->first_name_patient.' '.$scheduledSMS->last_name_patient.' - '.$scheduledSMS->phone ,
            'sending_date' => $scheduledSMS->updated_at->timestamp ,
        ];

    }
}
