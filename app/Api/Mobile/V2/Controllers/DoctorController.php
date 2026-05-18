<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralDoctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class DoctorController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('mobile.guard');
    }

    /**
     * @OA\Get(
     *   path="/api/mobile/doctors",
     *   summary="Get all doctors",
     *   description="list of doctors",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @property string $email
     */
    public function index(Request $request): JsonResponse
    {
        $offset = $request->query('offset', 5);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'asc');
        $lang = $request->header('lang', "fr");
        $user_id = auth('mobile-api')->id();

        $central_doctors = CentralDoctor::with([
            'specialities',
            'country',
            'city',
            'votes',
            'favoriteByCentralPatients' => function ($query) use ($user_id) {
                $query->where('central_patient_id', $user_id);
            },
        ])->withCount('votes')
            ->where('is_website_visible', true)
            ->whereNull('old_tenant_id');

        if ($request->filled('type')) {
            $types = ['is_home', 'is_office', 'is_remote'];
            if (in_array($request->type, $types, true)) {
                $central_doctors = $central_doctors->where($request->type, true);
            }
        }

        if ($request->filled('doctor')) {
            $search = $request->doctor;
            $sub_names = explode(' ', $search);

            $central_doctors = $central_doctors->where(function ($query) use ($sub_names) {
                foreach ($sub_names as $sub_name) {
                    $query->where(function ($subQuery) use ($sub_name) {
                        $subQuery->where('name', 'ILIKE', "%{$sub_name}%")
                            ->orWhere('name_ar', 'ILIKE', "%{$sub_name}%");
                    });
                }
            });
        }

        if ($request->filled('speciality_id')) {
            $speciality_id = $request->speciality_id;
            $central_doctors = $central_doctors
                ->whereHas('specialities', function ($query) use ($speciality_id) {
                    $query->where('specialities.id', $speciality_id);
                });
        }

        if ($request->filled('city_id')) {
            $central_doctors = $central_doctors->where('city_id', $request->city_id);
        }

        if ($request->filled('language_id')) {
            $central_doctors = $central_doctors
                ->whereJsonContains('profile_languages_json', [['id' => (int) $request->language_id]]);
        }

        $central_doctors = $central_doctors->orderByRaw('tenant_id IS NULL ASC')
            ->orderBy($order_by, $order);

        $list_doctors = $central_doctors->paginate($offset, ['*'], 'page', $page);
        foreach ($list_doctors as $key => $central_doctor) {
            $list_doctors[$key] = $central_doctor->mobileIndexToArray($lang, $user_id);
        }

        return response()->json($list_doctors);
    }

    /**
     * @OA\Get(
     *   path="/api/mobile/doctors/{id}",
     *   summary="Get detail of doctor",
     *   description="show doctor",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @property string $email
     */
    public function show($id, Request $request): Response
    {
        $lang = $request->header('lang', "fr");
        $user_id = auth('mobile-api')->id();

        $central_doctor = CentralDoctor::with([
            'specialities',
            'country',
            'votes',
            'city',
            'favoriteByCentralPatients' => function ($query) use ($user_id) {
                $query->where('central_patient_id', $user_id);
            },
        ])->withCount('votes')->find($id);

        if (!$central_doctor) {
            return ResponseBuilder::asError(404)->withMessage('central_doctor_not_found')->build();
        }

        return ResponseBuilder::success($central_doctor->mobileShowToArray($lang, $user_id));
    }

    /**
     * @OA\Get(
     *   path="/api/mobile/doctors/{id}/free-slots",
     *   summary="Get available slots of doctor",
     *   description="available slots of  doctor",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @property string $email
     */
    public function getFreeSlots($id, Request $request): Response
    {
        $lang = $request->header('lang', "fr");

        $rules = [
            'type' => 'required|integer',
            'dates' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $central_doctor = CentralDoctor::find($id);
        if (!$central_doctor) {
            return ResponseBuilder::asError(404)->withMessage('central_doctor_not_found')->build();
        }

        $dates = explode(',', $request->dates);

        return ResponseBuilder::success($central_doctor->freeSlotsToArray($lang, $dates, $request->type));
    }

    /**
     * @OA\Get(
     *   path="/api/mobile/doctors/{id}/appointment-types",
     *   summary="Get available appointment types of doctor",
     *   description="available appointment types of  doctor",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @property string $email
     */
    public function getAppointmentsTypes($id, Request $request): Response
    {
        $central_doctor = CentralDoctor::find($id);
        if (!$central_doctor) {
            return ResponseBuilder::asError(404)->withMessage('central_doctor_not_found')->build();
        }

        $appointment_types = $central_doctor->appointment_types_json ?? [];

        foreach ($appointment_types as &$appointment_type) {
            if ($appointment_type['isRemote']) {
                $appointment_type['flag'] = 'isRemote';
            } elseif ($appointment_type['isAtHome']) {
                $appointment_type['flag'] = 'isAtHome';
            } else {
                $appointment_type['flag'] = 'isOffice';
            }
        }

        usort($appointment_types, function ($a, $b) {
            $order_by = ["isOffice", "isRemote", "isAtHome"];
            $pos_a = array_search($a['flag'], $order_by);
            $pos_b = array_search($b['flag'], $order_by);

            return $pos_a <=> $pos_b;
        });

        return ResponseBuilder::success($appointment_types);
    }

    /**
     * @OA\Get(
     *   path="/api/mobile/doctors/{id}/votes",
     *   summary="Get available votes of doctor",
     *   description="available votes of  doctor",
     *   tags={"MOBILE"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     * )
     *
     * @property string $email
     */
    public function getVotes($id, Request $request): Response
    {
        $offset = $request->query('offset', 5);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $central_doctor = CentralDoctor::with('votes.patient.documents')->find($id);
        if (!$central_doctor) {
            return ResponseBuilder::asError(404)->withMessage('central_doctor_not_found')->build();
        }

        $votes = $central_doctor->votes()->orderBy($order_by, $order);

        $list_votes = [];
        $votes = $votes->paginate($offset, ['*'], 'page', $page);
        foreach ($votes as $key => $vote) {
            $list_votes[$key] = $vote->toArray();
        }
        return response()->json($list_votes);
    }

}
