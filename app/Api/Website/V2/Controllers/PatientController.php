<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\SuggestDoctorMailJob;
use App\Models\Central\CentralAppointment;
use App\Models\Central\CentralPatient;
use App\Models\Central\DoctorRecommendation;
use Auth;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class PatientController
 * @package App\Api\Website\V2\Controllers
 * @OA\Tag(
 *     name="Auth Website",
 *     description="API Endpoints of Authentification"
 * )
 */
class PatientController extends Controller
{


    /**
     *
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('recaptchaMiddleware', ['only' => ['suggestDoctor']]);
    }

    /**
     * @OA\Patch (
     *   path="/api/website/patients/changepassword",
     *   summary="Update password",
     *   tags={"Website"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     * @return Response
     */
    public function changePassword(Request $request): Response
    {


        $rules = [
            'password' => 'required',
            'new_password' => 'required',
            'new_confirm_password' => 'required|same:new_password',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withMessage("")->withData($v->errors()->messages())->build();
        }
        $patient = Auth::user();
        $password = $patient->password;
        if (Hash::check($request->get('password'), $password)) {
            $patient->password = $request->get('new_password');
        } else {
            return ResponseBuilder::asError(422)->withMessage('wrong_current_password')->build();
        }
        $patient->save();
        return ResponseBuilder::asSuccess()->withMessage('password_changed')->withData([
            'status' => 'ok'
        ])->build();
    }


    /**
     * @OA\Get (
     *   path="/api/website/profile",
     *   summary="get profile details",
     *   tags={"Website"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return Response
     */
    public function profile(): Response
    {
        $patient = Auth::user();
        return ResponseBuilder::asSuccess()->withData($this->patientToArray($patient))->build();
    }

    public function patientToArray(CentralPatient $patient): array
    {
        return [
            'email' => $patient->email,
            'first_name' => $patient->first_name,
            'last_name' => $patient->last_name,
            'birth_date' => $patient->birth_date,
            'mobile' => $patient->mobile,
            'address' => $patient->address,
            'cin' => $patient->cin,
            'gender' => $patient->gender,
            'city' => $patient->city_id ? optional($patient->city)->name : '',
            'city_id' => $patient->city_id,
            'country' => $patient->city_id ? optional($patient->city)->country->name : '',
            'country_id' => $patient->city_id ? optional($patient->city)->country->id : ''
        ];
    }

    /**
     * get doctors
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/patients/appointments/history",
     *   summary="Get history appointments",
     *   description="list of history appoitments",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="number of page (default=1)"
     *     ),
     *   @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         description="offset  of page (default=12)"
     *     ),
     *   @OA\Parameter(
     *         name="order_by",
     *         in="query",
     *         description="order by(default=name)"
     *     ),
     *   @OA\Parameter(
     *         name="order",
     *         in="query",
     *         description="order(default=asc)"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     */
    public function appointmentsHistory(Request $request)
    {
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 4);
        $order_by = $request->query('order_by', 'start_date');
        $order = $request->query('order', 'desc');
        $lang = $request->header('lang', "fr");

        $patient = Auth::user();
        $now = Carbon::now()->getTimestamp();
        
        checkExpiredCentralAppointmentRDVsFromCentral();

        $centralAppointments = CentralAppointment::where('central_patient_id', $patient->id)
            ->where('start_date', '<', $now)
            ->where('status', '!=', 'canceled')
            ->orderBy($order_by, $order)
            ->get();

        $listAppointments = [];
        foreach ($centralAppointments as $centralAppointment) {
            $listAppointments[] = $centralAppointment->asArray($lang);
        }
        $data = $this->paginate($listAppointments, $offset, $page);
        $data = array_merge($data->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::success($data);

    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    public function paginate($items, $perPage = 5, $page = null, $options = [])
    {
        $page = $page ?: (Paginator::resolveCurrentPage() ?: 1);
        $items = $items instanceof SupportCollection ? $items : SupportCollection::make($items);
        return new LengthAwarePaginator($items->forPage($page, $perPage)->values(), $items->count(), $perPage, $page,
            $options);
    }

    /**
     * get doctors
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/patients/appointments/history/canceled",
     *   summary="Get history of canceled appointments",
     *   description="list of history canceled appoitments",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="number of page (default=1)"
     *     ),
     *   @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         description="offset  of page (default=12)"
     *     ),
     *   @OA\Parameter(
     *         name="order_by",
     *         in="query",
     *         description="order by(default=name)"
     *     ),
     *   @OA\Parameter(
     *         name="order",
     *         in="query",
     *         description="order(default=asc)"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     */
    public function canceledAppointmentsHistory(Request $request)
    {
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 4);
        $order_by = $request->query('order_by', 'start_date');
        $order = $request->query('order', 'desc');
        $lang = $request->header('lang', "fr");

        $patient = Auth::user();
        $now = Carbon::now()->getTimestamp();

        $centralAppointments = CentralAppointment::where('central_patient_id', $patient->id)
            ->where('status', 'canceled')
            ->orderBy($order_by, $order)
            ->get();

        $listAppointments = [];
        foreach ($centralAppointments as $centralAppointment) {
            $listAppointments[] = $centralAppointment->asArray($lang);
        }
        $data = $this->paginate($listAppointments, $offset, $page);
        $data = array_merge($data->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::success($data);

    }

    /**
     * get upcoming appointments
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/patients/appointments/upcoming",
     *   summary="Get upcoming appointments",
     *   description="list of upcoming appoitments",
     *   tags={"Website"},
     *   @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="number of page (default=1)"
     *     ),
     *   @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         description="offset  of page (default=12)"
     *     ),
     *   @OA\Parameter(
     *         name="order_by",
     *         in="query",
     *         description="order by(default=name)"
     *     ),
     *   @OA\Parameter(
     *         name="order",
     *         in="query",
     *         description="order(default=asc)"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     */
    public function upcomingAppointments(Request $request)
    {
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 4);
        $order_by = $request->query('order_by', 'start_date');
        $order = $request->query('order', 'desc');
        $lang = $request->header('lang', "fr");

        $patient = Auth::user();
        $now = Carbon::now()->getTimestamp();
        $centralAppointments = CentralAppointment::where('central_patient_id', $patient->id)->where('start_date', '>=',
            $now)->where('status', '!=', 'canceled')->orderBy($order_by, $order)->get();
        $listAppointments = [];
        foreach ($centralAppointments as $centralAppointment) {
            $listAppointments[] = $centralAppointment->asArray($lang);
        }
        $data = $this->paginate($listAppointments, $offset, $page);
        $data = array_merge($data->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::success($data);

    }

    /**
     * Update Profile Patient
     * @OA\Patch(
     *   path="/api/website/profile",
     *   summary="Update profile patient info",
     *   description="Update profile patient",
     *   tags={"Website"},
     *     @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="application/json",
     *             @OA\Schema(
     *                  @OA\Property(property="last_name", type="string"),
     *                  @OA\Property(property="first_name", type="string"),
     *                  @OA\Property(property="email", type="string"),
     *                  @OA\Property(property="gender", type="string", enum={"male","female"}),
     *                  @OA\Property(property="cin", type="string"),
     *                  @OA\Property(property="birth_date", type="string",format="date"),
     *                  @OA\Property(property="mobile", type="string"),
     *                  @OA\Property(property="landline", type="string"),
     *                  @OA\Property(property="address", type="string"),
     *                  @OA\Property(property="ipp", type="string"),
     *                  @OA\Property(property="city_id", type="integer"),
     *             )
     *         )
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return Response
     */
    public function updateProfile(Request $request)
    {
        $patient = Auth::user();
        $rules = [
            'email' => 'email|unique:central_patients,email,' . $patient->id,
            'mobile' => 'unique:central_patients,mobile,' . $patient->id,
            'cin' => 'min:5',
            'gender' => 'in:male,female',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $patient->update($request->only([
            'email', 'first_name', 'last_name', 'cin', 'gender', 'birth_date', 'mobile', 'address', 'ipp', 'city_id'
        ]));

        return ResponseBuilder::asSuccess(200)->withMessage('updated_successfully')->withData($this->patientToArray($patient))->build();
    }


    /**
     * send suggest Doctor
     * @param  Request  $request
     * @return Response
     *
     * @OA\Post(
     *   path="/api/website/suggest/doctor",
     *   summary="send suggest Doctor",
     *   tags={"Website"},
     *     @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="application/json",
     *             @OA\Schema(
     *                  @OA\Property(property="last_name", type="string"),
     *                  @OA\Property(property="first_name", type="string"),
     *                  @OA\Property(property="email", type="string"),
     *                  @OA\Property(property="mobile", type="string"),
     *                  @OA\Property(property="country", type="string"),
     *                  @OA\Property(property="city", type="string"),
     *                  @OA\Property(property="speciality", type="string"),
     *             )
     *         )
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     */
    public function suggestDoctor(Request $request)
    {
        $rules = [
            'first_name' => 'required|min:3',
            'last_name' => 'required|min:3',
            'email' => 'nullable|email',
            'country_id' => 'required|exists:countries,id',
            'city_id' => 'required|exists:cities,id',
            'speciality_id' => 'required|exists:specialities,id',
            'mobile' => 'required',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $patient = auth('website-api')->user();

        $recommended_doctor = new DoctorRecommendation();
        $recommended_doctor->central_patient_id = $patient->id;
        $recommended_doctor->first_name = $request->first_name;
        $recommended_doctor->last_name = $request->last_name;
        $recommended_doctor->email = $request->email;
        $recommended_doctor->country_id = $request->country_id;
        $recommended_doctor->city_id = $request->city_id;
        $recommended_doctor->speciality_id = $request->speciality_id;
        $recommended_doctor->mobile = $request->mobile;
        $recommended_doctor->save();

        SuggestDoctorMailJob::dispatch($recommended_doctor);
        return ResponseBuilder::success();
    }


    /**
     * api get search for footer
     * @param  Request  $request
     * @return Response
     *
     * @OA\Post(
     *   path="/api/website/footer/search/list",
     *   summary="api get search for footer",
     *   tags={"Website"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     */
    public function footerSearchList(Request $request)
    {
        $lang = $request->header('lang', "fr");
        // default is fr file
        $resource = file_exists(resource_path("footer/$lang.json")) ? resource_path("footer/$lang.json") : resource_path("footer/fr.json");
        $listsearch = json_decode(file_get_contents($resource), true);
        return ResponseBuilder::success($listsearch);
    }
}
