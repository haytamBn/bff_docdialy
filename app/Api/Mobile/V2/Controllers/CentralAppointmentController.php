<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Appointment;
use App\Http\Controllers\Controller;
use App\Jobs\SendAppointmentRestrictionsEmailJob;
use App\Models\Central\CentralAppointment;
use App\Models\Central\CentralDoctor;
use App\Models\Central\GlobalAppointment;
use App\OnlineAppointment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Tenancy;

class CentralAppointmentController extends Controller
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
     * get doctors
     * @return Response
     *
     * @OA\Get(
     *   path="/api/website/patients/appointments",
     *   summary="Get all appointments",
     *   description="list of  appoitments",
     *   tags={"MOBILE"},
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
    public function index(Request $request)
    {
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 4);
        $order_by = $request->query('order_by', 'start_date');
        $order = $request->query('order', 'desc');
        $lang = $request->header('lang', "fr");
        $status = $request->query('status', 'history'); // ['history', 'upcoming', 'canceled']

        $user_id = auth('mobile-api')->id();
        $now = Carbon::now()->timestamp;

        checkExpiredCentralAppointmentRDVsFromCentral();

        $central_appointments = CentralAppointment::with([
            'doctor.specialities',
            'doctor.city',
            'doctor.country',
        ])
            ->whereHas('doctor')
            ->where('central_patient_id', $user_id);

        switch ($status) {
            case 'canceled':
                $central_appointments = $central_appointments->where('status', 'canceled');
                break;

            case 'upcoming':
                $central_appointments = $central_appointments->where('start_date', '>=', $now)
                    ->where('status', '!=', 'canceled');
                break;

            case 'history':
                $central_appointments = $central_appointments->where('start_date', '<', $now)
                    ->where('status', '!=', 'canceled');
                break;

            default:
                $central_appointments = $central_appointments->where('id', null);
                break;

        }

        $central_appointments = $central_appointments->orderBy($order_by, $order)
            ->paginate($offset, ['*'], 'page', $page);

        $list_appointments = [];
        foreach ($central_appointments as $central_appointment) {
            $list_appointments[] = $central_appointment->mobileToArray($lang);
        }

        return response()->json($list_appointments);
    }

    /**
     * @OA\Post (
     *   path="/api/mobile/appointments",
     *   summary="store a appointments",
     *   tags={"MOBILE"},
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
    public function store(Request $request): Response
    {
        $rules = [
            'central_doctor_id' => 'required|exists:central_doctors,id',
            'type_appointment_id' => 'required|integer',
            'start_date' => 'required|numeric',
            'end_date' => 'required|numeric|gt:start_date',
            'is_booked_for_other' => 'required|boolean',
            'other_first_name' => 'required_if:is_booked_for_other,true',
            'other_last_name' => 'required_if:is_booked_for_other,true',
            'other_family_relations' => 'required_if:is_booked_for_other,true|in:father,mother,brother,sister,husband,wife,son,daughter,other'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $doctor = CentralDoctor::find($request->central_doctor_id);
        if (!$doctor->tenant_doctor_id) {
            return ResponseBuilder::asError(422)->withMessage('is_not_a_docdialy_doctor')->build();
        }
        $patient = auth('mobile-api')->user();
        $request['central_patient_id'] = $patient->id;

        $same_appointment_exists = $this->sameAppointmentsExist($request->all(), $patient, $doctor);
        if ($same_appointment_exists['status']) {
            return ResponseBuilder::asError(422)->withMessage($same_appointment_exists['message'])->build();
        }

        $appointment = new CentralAppointment($request->all());
        if ($appointment->save()) {
            $details = [
                'patient_first_name' => $patient->first_name ?? null,
                'patient_last_name' => $patient->last_name ?? null,
                'doctor_email' => $doctor->email ?? null,
                'doctor_name' => 'Dr ' . $doctor->name ?? null,
                'appointment_date' => $request['start_date'] ? Carbon::createFromTimestamp($request['start_date'])->format('d/m/Y à H:i') : null,
            ];
            if ($details['doctor_email']) {
                SendAppointmentRestrictionsEmailJob::dispatch($details, 'pending_book_online_appointment');
            }

            $tenant = Tenancy::find($doctor->tenant_id);
            $tenant_appointment = $tenant->run(function ($tenant) use ($request, $doctor, $appointment, $patient) {
                $onlineAppointment = new OnlineAppointment();
                if ($appointment->is_booked_for_other) {
                    $onlineAppointment->first_name = $appointment->other_first_name;
                    $onlineAppointment->last_name = $appointment->other_last_name;
                    $onlineAppointment->is_booked_for_other = $appointment->is_booked_for_other;
                    $onlineAppointment->other_family_relations = $appointment->other_family_relations;
                    $onlineAppointment->contact_first_name = $patient->first_name;
                    $onlineAppointment->contact_last_name = $patient->last_name;
                    $onlineAppointment->contact_email = $patient->email;
                    if ($request->gender) {
                        $onlineAppointment->gender = $request->gender;
                    }
                    if ($patient->mobile) {
                        $onlineAppointment->contact_mobile = $patient->mobile;
                    }
                    if ($patient->address) {
                        $onlineAppointment->contact_address = $patient->address;
                    }
                } else {
                    $onlineAppointment->first_name = $patient->first_name;
                    $onlineAppointment->last_name = $patient->last_name;
                    $onlineAppointment->gender = $patient->gender;
                    $onlineAppointment->address = $patient->address;
                    if ($patient->cin) {
                        $onlineAppointment->cin = $patient->cin;
                    }
                    if ($patient->mobile) {
                        $onlineAppointment->mobile = $patient->mobile;
                    }
                    if ($patient->birth_date) {
                        $onlineAppointment->birth_date = $patient->birth_date;
                    }

                }
                $onlineAppointment->central_patient_id = $patient->id;
                $onlineAppointment->central_appointment_id = $appointment->id;
                if ($appointment->type_appointment_label) {
                    $onlineAppointment->type_appointment_label = $appointment->type_appointment_label;
                }
                $onlineAppointment->type_appointment_id = $appointment->type_appointment_id;
                $onlineAppointment->start_date = $appointment->start_date;
                $onlineAppointment->end_date = $appointment->end_date;
                if ($appointment->expiry_date) {
                    $onlineAppointment->expiry_date = $appointment->expiry_date;
                }
                $onlineAppointment->doctor_id = $doctor->tenant_doctor_id;
                $onlineAppointment->save();
                return $onlineAppointment;
            });

            return ResponseBuilder::success($appointment);
        }
        return ResponseBuilder::error(500);
    }

    public function sameAppointmentsExist($request, $patient, $doctor): array
    {
        $now = Carbon::now();
        $start_date = Carbon::createFromTimestamp($request['start_date']);

        $start_date_start_of_day = $start_date->copy()->startOfDay();
        $start_date_end_of_day = $start_date->copy()->endOfDay();

        $startOfDay = clone $now;
        $endOfDay = clone $now;
        $startOfDay = $startOfDay->startOfDay();
        $endOfDay = $endOfDay->endOfDay();

        $central_appointments = CentralAppointment::query()
            ->where('central_patient_id', $request['central_patient_id'])
            ->where('central_doctor_id', $request['central_doctor_id'])
            ->whereIn('status', ['planned', 'pending']);

        $same_day_appointments_exists = clone $central_appointments;
        $same_day_appointments_exists = $same_day_appointments_exists
            ->whereBetween('start_date', [$start_date_start_of_day->timestamp, $start_date_end_of_day->timestamp])
            ->exists();

        $details = [
            'patient_id' => $patient->id,
            'patient_first_name' => $patient->first_name ?? null,
            'patient_last_name' => $patient->last_name ?? null,
            'doctor_id' => $doctor->id,
            'doctor_name' => 'Dr ' . $doctor->name ?? null,
            'appointment_date' => $start_date->toDateString(),
        ];

        if ($same_day_appointments_exists) {
            SendAppointmentRestrictionsEmailJob::dispatch($details, 'same_day');
            return ['status' => true, 'message' => 'same_day_appointments_exists'];
        }

        $appointments_in_row_count = clone $central_appointments;
        $appointments_in_row_count = $appointments_in_row_count->whereBetween('created_at', [$startOfDay, $endOfDay])
            ->where('start_date', '>=', $now->timestamp)
            ->count();

        if ($appointments_in_row_count >= 3) {
            SendAppointmentRestrictionsEmailJob::dispatch($details, 'appointments_in_row');
            return ['status' => true, 'message' => 'appointments_in_row_exists'];
        }

        return ['status' => false, 'message' => null];
    }


    /**
     *
     * @OA\Patch (
     *   path="/api/mobile/appointments/cancel/{id}",
     *   summary="Cancel appointment",
     *   tags={"website"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="central appointment id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function cancelRDV($id): Response
    {
        $patient = auth('mobile-api')->user();
        $appointment = CentralAppointment::where('id', $id)
            ->where('central_patient_id', $patient->id)
            ->first();
        if (!$appointment) {
            return ResponseBuilder::asError(422)->withMessage('invalid_appointment')->build();
        }

        if ($appointment->status !== 'canceled') {
            $tenant = Tenancy::find($appointment->doctor->tenant_id);
            $tenant_appointment = $tenant->run(function ($tenant) use ($appointment) {
                $onlineAppointment = OnlineAppointment::where('central_appointment_id', $appointment->id)->first();
                if ($onlineAppointment === null) {
                    return false;
                }
                $onlineAppointment->status = 'canceled';
                $onlineAppointment->reason_for_delete = 'patient';
                $onlineAppointment->save();
                if ($onlineAppointment->appointment_id) {
                    $tenant_appointment = Appointment::find($onlineAppointment->appointment_id);
                    if ($tenant_appointment === null) {
                        return false;
                    }
                    $tenant_appointment->status = 'canceled';
                    $tenant_appointment->reason_for_delete = 'patient';
                    $tenant_appointment->save();
                    $global_appointment = GlobalAppointment::where('central_doctor_id', $appointment->central_doctor_id)
                        ->where('tenant_appointment_id', $tenant_appointment->id)
                        ->where('start_date', $tenant_appointment->start_date)
                        ->where('end_date', $tenant_appointment->end_date)
                        ->first();

                    if ($global_appointment) {
                        $global_appointment->delete();
                    }
                }
                return true;
            });
            if ($tenant_appointment) {
                $appointment->status = 'canceled';
                $appointment->reason_for_delete = 'patient';
                $appointment->save();
            }
            return ResponseBuilder::asSuccess(200)->withMessage('successful_operation')->build();
        }
        return ResponseBuilder::asError(422)->withMessage('already_canceled')->build();
    }
}
