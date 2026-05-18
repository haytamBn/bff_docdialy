<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Timeslot;
use App\User;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

/**
 * Class TimeslotController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="TimeSlot",
 *     description="API Endpoints of TimeSlotControllers"
 * )
 */
class TimeslotController extends Controller
{


    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:setting-list|setting-create|setting-edit|setting-delete', ['only' => ['index', 'store', 'getGlobalAppointments','getCurrentAppointments','getCurrentCountStatusAppointments']]);
        $this->middleware('permission:setting-create', ['only' => ['store']]);
        $this->middleware('permission:setting-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:setting-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/appointments/timeslot/{id}",
     *   summary="Delete timeslot",
     *   tags={"Type", "TimeSlot"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointment Timeslot id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index($id = null)
    {
        if (isset($id)) {
            $user = User::find($id);
            if(!$user) {
                return ResponseBuilder::asError(404)->withMessage("Doctor not found")->build();
            }
        } else {
            $user = Auth::user();
            if (!$user->isDoctor) {
                return ResponseBuilder::asError(401)->withMessage('You are not a doctor!')->build();
            }
        }

        $timeslots = Timeslot::where('doctor_id', $user->id);
        // return ResponseBuilder::success($timeslots->get());
        // difference is in the method "success" the response code is set 0
        return ResponseBuilder::asSuccess(200)->withData($timeslots->get())->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/config/appointments/timeslot",
     *   summary="Add Type Timeslot",
     *   tags={"Type", "TimeSlot"},
     *
     *  @OA\RequestBody(
     *         required=true,
     *         description="TimeSlot object",
     *         @OA\JsonContent(ref="#/components/schemas/TimeslotRequest")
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
        $user = Auth::user();
        $rules = [
            'day' => 'required|in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'morning_start_time' => 'nullable|date_format:H:i|before:morning_end_time|required_with:morning_end_time',
            'morning_end_time' => 'nullable|date_format:H:i|required_with:morning_start_time',
            'evening_start_time' => 'nullable|date_format:H:i|before:evening_end_time|required_with:evening_end_time',
            'evening_end_time' => 'nullable|date_format:H:i|required_with:evening_start_time'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('You are not a doctor!')->build();
        }

        $timeslot = Timeslot::where(['doctor_id' => $user->id, 'day' => $request->day]);
        if ($timeslot->count() != 0) {
            return ResponseBuilder::asError(403)->withMessage("You already have a Timeslot for {$request->day}")->build();
        }

        $timeslot = new Timeslot($request->all());
        $timeslot->doctor_id = $user->id;

        if ($timeslot->save()) {
            return ResponseBuilder::success($this->toArray($timeslot));
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/config/appointments/timeslot/{id}",
     *   summary="Update Timeslot",
     *   tags={"Type", "TimeSlot"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="timeslot id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Type Agenda object",
     *         @OA\JsonContent(ref="#/components/schemas/TimeslotRequest")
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
    public function update(Request $request, $id)
    {
        $user = Auth::user();

        $rules = [
            'day' => 'in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'morning_start_time' => 'nullable|date_format:H:i|before:morning_end_time|required_with:morning_end_time',
            'morning_end_time' => 'nullable|date_format:H:i|required_with:morning_start_time',
            'evening_start_time' => 'nullable|date_format:H:i|before:evening_end_time|required_with:evening_end_time',
            'evening_end_time' => 'nullable|date_format:H:i|required_with:evening_start_time'
        ];

        if($request->morning_start_time==null){
            $rules=array_diff_key($rules,['morning_start_time'=>0,'morning_end_time'=>0]);
        }
        if($request->evening_start_time==null){
            $rules=array_diff_key($rules,['evening_start_time'=>0,'evening_end_time'=>0]);
        }



        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('You are not a doctor!')->build();
        }


        $timeslot = Timeslot::find($id);
        if($timeslot){
            $timeslot->update($request->all());
            if($request->morning_start_time==null || $request->morning_end_time==null){
                    $timeslot->morning_end_time=null;
                    $timeslot->morning_start_time=null;
            }
            if($request->evening_start_time==null || $request->evening_end_time==null){
                    $timeslot->evening_end_time=null;
                    $timeslot->evening_start_time=null;
            }
            $timeslot->save();
            return ResponseBuilder::success($this->toArray($timeslot));
        }else{
            return ResponseBuilder::asError(404)->withMessage('Timeslot not found')->build();
        }
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenant/config/appointments/timeslot/{id}",
     *   summary="Delete timeslot",
     *   tags={"Type", "TimeSlot"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointment Timeslot id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function destroy(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('You are not a doctor!')->build();
        }

        $timeslot = Timeslot::find($id);
        if ($timeslot) {
            $timeslot->delete();
            return ResponseBuilder::success();
        }else{
            return ResponseBuilder::asError(404)->withMessage('Timeslot not found')->build();
        }
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Timeslot $timeslot)
    {

        return [
            'id' => $timeslot->id,
            'doctor_id' => $timeslot->doctor_id,
            'day' => $timeslot->day,
            'morning_start_time' => $timeslot->morning_start_time,
            'morning_end_time' => $timeslot->morning_end_time,
            'evening_start_time' => $timeslot->evening_start_time,
            'evening_end_time' => $timeslot->evening_end_time,
        ];
    }


}
