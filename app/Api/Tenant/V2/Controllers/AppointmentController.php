<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Appointment;
use App\AppointmentType;
use App\Consultation;
use App\Helper\TeleconsultationLimitHelper;
use App\Http\Controllers\Controller;
use App\Jobs\CancelationBookOnlineAppointmentMailJob;
use App\Jobs\ConfirmationBookOnlineAppointmentMailJob;
use App\Jobs\TeleconsultationConfirmationMailJob;
use App\Jobs\TeleconsultationPaymentJob;
use App\Models\Central\Cabinet;
use App\Models\Central\CentralAppointment;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralPatient;
use App\Models\Central\GlobalAppointment;
use App\OnlineAppointment;
use App\Patient;
use App\PatientContact;
use App\User;
use Carbon\Carbon;
use DateTime;
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Twilio\Jwt\AccessToken;
use Twilio\Jwt\Grants\VideoGrant;

/**
 * Class AppointmentController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Agenda",
 *     description="API Endpoints of AppointmentControllers"
 * )
 */
class AppointmentController extends Controller
{


    private $validator = [
        'role' => ['required', 'integer', 'in:0,1'],
        'session_name' => ['required', 'string', 'max:200'],
    ];

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:agenda-list|agenda-create|agenda-edit|agenda-delete', [
            'only' => [
                'index', 'store', 'getGlobalAppointments', 'getCurrentAppointments', 'getCurrentCountStatusAppointments'
            ]
        ]);
        $this->middleware('permission:agenda-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:agenda-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:agenda-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/appointments",
     *   summary="Add Agenda",
     *   tags={"Agenda"},
     *
     *  @OA\RequestBody(
     *         required=true,
     *         description="Agenda object",
     *         @OA\JsonContent(ref="#/components/schemas/AppointmentRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     * @throws GuzzleException
     */
    public function store(Request $request)
    {
        if ($request->type_id) {
            $appointmentType = AppointmentType::find($request->type_id);
            if ($appointmentType && $appointmentType->isRemote) {
                if (!TeleconsultationLimitHelper::canConsume($appointmentType->duration)) {
                    return ResponseBuilder::asError(403)
                        ->withMessage('exceeding_limit_authorized_teleconsultation')
                        ->build();
                }
            }
        }

        $rules = [
            'doctor_id' => 'required',
            'patient_id' => 'required',
            'type_id' => 'required',
            'start_date' => 'required|numeric',
            'end_date' => 'required|numeric',
            'arrived_at' => 'numeric|nullable',
            'status' => 'in:planned,waiting_room,in_consultation,canceled,finished',

        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $doctor = User::find($request->doctor_id);


        if ($doctor->access_from && $doctor->access_to) {
            $start_date = Carbon::createFromTimestamp($request->start_date)->toTimeString();
            $end_date = Carbon::createFromTimestamp($request->end_date)->toTimeString();
            $doctorAccessFrom = $doctor->access_from;
            $doctorAccessTo = $doctor->access_to;
            // dd(Carbon::parse($request->start_date)->setTimezone('Africa/Casablanca')->format('H:i:s'));

            if (($start_date < $doctorAccessFrom) || ($end_date > $doctorAccessTo)) {
                return ResponseBuilder::asError(422)->withMessage('appointment_cannot_be_out_of_doctor_timing')->build();
            }
        } else {
            return ResponseBuilder::asError(422)->withMessage('doctor_active_duration_is_not_set')->build();
        }

        if (!$request->has('status')) {
            $request->merge(['status' => 'planned']);
        }
        $appointment = new Appointment($request->all());
        $appointmentType = AppointmentType::find($request->type_id);

        if (!$appointmentType) {
            return ResponseBuilder::asError(404)->withMessage('appointmentType not found')->build();
        } else {
            $appointment->type_id = $appointmentType->id;
            $appointment->isPaid = $appointmentType->price === 0;
            $appointment->teleconsultationIsPaid = $appointmentType->price === 0 && $appointmentType->isRemote;
            $appointmentType->isModifiable = false;
            $appointmentType->save();
        }
        if ($appointment->save()) {
            $tenant_id = tenant('id');
            if ($appointmentType->prepaid) {
                $roomId = $this->generateRoomId($appointment->id, $tenant_id, $request->patient_id);
                if ($appointmentType->isRemote) {
                    $appointment->update(['teleconsultation' => $roomId, 'reference_payment' => $roomId]);
                } else {
                    $appointment->update(['reference_payment' => $roomId]);
                }
                $appointment->save();
                $this->sendMailTeleconsultation($appointment);
            } elseif ($appointmentType->isRemote) {
                $roomId = $this->generateRoomId($appointment->id, $tenant_id, $request->patient_id);
                $appointment->update(['teleconsultation' => $roomId, 'reference_payment' => $roomId]);
                $appointment->teleconsultationIsPaid = true;
                $appointment->save();
                $this->sendMailTeleconsultation($appointment);
            }

            $patient = Patient::find($request->patient_id);
            $this->syncAppointmentWithCentralPatient($tenant_id, $doctor,
                $patient,
                $appointment,
                $appointmentType);

            return ResponseBuilder::success($this->toArray($appointment));
        }

        return ResponseBuilder::error(500);
    }

    public function generateRoomId($appointment_id, $tenant_id, $patient_id)
    {
        $string = $appointment_id . $tenant_id . $patient_id;
        return md5($string);
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/appointments/{id}",
     *   summary="Update Agenda",
     *   tags={"Agenda"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointment id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Agenda object",
     *         @OA\JsonContent(ref="#/components/schemas/AppointmentRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function update($id, Request $request)
    {
        $rules = [

            'start_date' => 'numeric',
            'end_date' => 'numeric',
            'arrived_at' => 'numeric|nullable',
            'status' => 'in:planned,waiting_room,in_consultation,canceled,finished',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $eight_hours = 3600 * 8;
            if ($request->end_date - $request->start_date > $eight_hours) {
                return ResponseBuilder::asError(422)->withMessage('appointment_cannot_be_more_than_eigth_hours')->build();
            }
        }

        $appointment = Appointment::find($id);
        if ($appointment) {
            if ($appointment->status === "canceled" || $appointment->status === "finished") {
                return ResponseBuilder::asError(422)->withMessage('cannot_update_canceled_or_finished_appointment')->build();
            }
            $appointment->update($request->all());
            //$appointment->save();
            /*
            if (!$appointment->isPaid && $appointment->type->prepaid && $mail) {
                $details['url'] = 'https://' . $appUrl . '/teleconsultation/' . $appointment->reference_payment . '/pay';
                Mail::to($mail)->send(new TeleconsultationPayment($details));
                TeleconsultationPaymentJob::dispatch($mail, $details);
            }*/

            $tenant_id = tenant('id');
            $this->syncAppointmentWithCentralPatient($tenant_id, $appointment->doctor,
                $appointment->patient,
                $appointment,
                $appointment->type,
                false);
            return ResponseBuilder::success($this->toArray($appointment));
        }

        return ResponseBuilder::asError(404)->withMessage('appointment not found')->build();
    }

    public function syncAppointmentWithCentralPatient(
        $tenant_id,
        User $doctor,
        Patient $patient,
        Appointment $appointment,
        AppointmentType $appointment_type,
        $is_created = true
    ) {
        $central_doctor = CentralDoctor::query()
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $doctor->id)
            ->first();
        if (!$central_doctor) {
            return null;
        }

        $central_patient_id = $patient->resolveCentralPatientId(true);
        if (!$central_patient_id) {
            return null;
        }

        $central_patient = CentralPatient::find($central_patient_id);

        if (!$is_created) {
            $online_appointment = OnlineAppointment::query()
                ->where('appointment_id', $appointment->id)
                ->where('central_patient_id', $central_patient_id)
                ->where('doctor_id', $doctor->id)
                ->first();
            if ($online_appointment) {
                $central_appointment = CentralAppointment::find($online_appointment->central_appointment_id);
                if (!$central_appointment) {
                    $central_appointment = new CentralAppointment();
                }
            } else {
                $online_appointment = new OnlineAppointment();
                $central_appointment = new CentralAppointment();
            }
        } else {
            $online_appointment = new OnlineAppointment();
            $central_appointment = new CentralAppointment();
        }

        $central_appointment->central_patient_id = $central_patient_id;
        $central_appointment->central_doctor_id = $central_doctor->id;
        $central_appointment->type_appointment_id = $appointment_type->id;
        $central_appointment->type_appointment_label = $appointment_type->name;
        $central_appointment->start_date = $appointment->start_date;
        $central_appointment->end_date = $appointment->end_date;
        $central_appointment->is_booked_for_other = false;
        $central_appointment->comment = $appointment->comment;
        $central_appointment->status = 'planned';

        if ($central_appointment->save()) {
            $online_appointment->first_name = $central_patient->first_name;
            $online_appointment->last_name = $central_patient->last_name;
            $online_appointment->status = 'planned';
            $online_appointment->gender = $central_patient->gender;
            $online_appointment->address = $central_patient->address;
            if ($central_patient->cin) {
                $online_appointment->cin = $central_patient->cin;
            }
            if ($central_patient->mobile) {
                $online_appointment->mobile = $central_patient->mobile;
            }
            if ($central_patient->birth_date) {
                $online_appointment->birth_date = $central_patient->birth_date;
            }
            $online_appointment->central_patient_id = $central_patient_id;
            $online_appointment->central_appointment_id = $central_appointment->id;
            if ($central_appointment->type_appointment_label) {
                $online_appointment->type_appointment_label = $central_appointment->type_appointment_label;
            }
            $online_appointment->type_appointment_id = $central_appointment->type_appointment_id;
            $online_appointment->start_date = $central_appointment->start_date;
            $online_appointment->end_date = $central_appointment->end_date;
            if ($central_appointment->expiry_date) {
                $online_appointment->expiry_date = $central_appointment->expiry_date;
            }
            $online_appointment->doctor_id = $central_doctor->tenant_doctor_id;
            $online_appointment->appointment_id = $appointment->id;
            $online_appointment->save();
        }
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(Appointment $appointment)
    {
        $consultation = Consultation::firstWhere('appointment_id', $appointment->id);
        $online_appointment = OnlineAppointment::firstWhere('appointment_id', $appointment->id);

        $type = optional($appointment->type);
        $patient = optional($appointment->patient);
        $doctor = optional($appointment->doctor);

        $is_teleconsultation_paid =
            $type->prepaid &&
            $type->isRemote &&
            !$type->isControle &&
            !$type->isAtHome
                ? $appointment->isPaid
                : null;

        return [
            'id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
            'patient' => trim($patient->first_name ?? null . ' ' . $patient->last_name ?? null),
            'gender' => $patient->civility ?? 'male',
            'phone' => $patient->mobile,

            'type_id' => $appointment->type_id,
            'type' => $type->name,

            'doctor_id' => $appointment->doctor_id,
            'doctor' => trim($doctor->first_name ?? null . ' ' . $doctor->last_name ?? null),

            'start_date' => $appointment->start_date ?? null,
            'end_date' => $appointment->end_date ?? null,
            'comment' => $appointment->comment ?? null,
            'status' => $appointment->status,
            'isPaid' => $appointment->isPaid,

            'isRemote' => $type->isRemote,
            'isAtHome' => $type->isAtHome,
            'isControle' => $type->isControle,
            'prepaid' => $type->prepaid,

            'consultation_id' => optional($consultation)->id,
            'current_step' => optional($consultation)->current_step,

            'color' => $type->color,
            'isPrepaid' => $type->prepaid,

            'arrived_at' => $appointment->arrived_at,
            'reference_payment' => $appointment->reference_payment,
            'cancellation_reason' => $appointment->reason_for_delete,

            'another_person' =>
                optional($online_appointment)->is_booked_for_other
                    ? trim(
                    optional($online_appointment)->first_name . ' ' .
                    optional($online_appointment)->last_name
                )
                    : null,

            'is_booked_for_other' => optional($online_appointment)->is_booked_for_other,

            'other_family_relations' =>
                optional($online_appointment)->is_booked_for_other
                    ? optional($online_appointment)->other_family_relations
                    : null,

            'is_teleconsultation_paid' => $is_teleconsultation_paid,
        ];
    }

    public function sendMailTeleconsultation(Appointment $appointment)
    {

        $tenantId = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
        $tenantHost = $cabinet->domain;

        $mail = ($appointment->patient->email) ? $appointment->patient->email : null;
        $details = [
            'firstname' => $appointment->patient->first_name,
            'civility' => $appointment->patient->civility,
            'appointment_date' => Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->isoFormat('LLLL'),
            'cabinet' => $cabinet->name,
            'address' => $cabinet->address,
            'city' => optional($cabinet->city)->name
        ];

        if (App::environment('local')) {
            $appUrl = env('BASE_URL');
        } else {
            $appUrl = $tenantHost;
        }
        if ((!$appointment->type->prepaid || $appointment->type->price <= 0) && $mail) {
            $details['url'] = 'https://' . $appUrl . '/teleconsultation/' . $appointment->teleconsultation;
            TeleconsultationConfirmationMailJob::dispatch($mail, $details);
        } elseif ($appointment->type->prepaid && ($appointment->type->price > 0) && $mail) {
            $details['url'] = 'https://' . $appUrl . '/cart/checkout/' . $appointment->teleconsultation;
            TeleconsultationPaymentJob::dispatch($mail, $details);

        }
    }

    /**
     *
     * @OA\Post(
     *   path="/api/myprisme/appointments",
     *   summary="Add Agenda",
     *   tags={"MyPrismeWebSite"},
     *
     *  @OA\RequestBody(
     *         required=true,
     *         description="Agenda object",
     *         @OA\JsonContent(ref="#/components/schemas/AppointmentRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function myPrsimeWebSiteStore(Request $request)
    {
        $rules = [
            'doctor_id' => 'required',
            'start_date' => 'required|numeric',
            'end_date' => 'required|numeric',
            'arrived_at' => 'numeric|nullable',
            'first_name' => 'required',
            'last_name' => 'required',
            'civility' => 'required|in:male,female',
            'mobile' => 'min:10',
        ];
//        $request['start_date']=Carbon::parse($request->start_date)->getTimestamp();
//        $request['end_date']=Carbon::parse($request->start_date)->getTimestamp();
        if ($request->has('birth_date')) {
            $rules['birth_date'] = 'nullable|date|date_format:Y-m-d';
        }

        if ($request->has('email') && $request->email) {
            $rules['email'] = 'email';
        }
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $dataPatient = [];
        $patient = Patient::where([
            ['first_name', $request->first_name],
            ['last_name', $request->last_name],
        ]);
        $dataPatient['first_name'] = $request->first_name;
        $dataPatient['last_name'] = $request->last_name;
        $dataPatient['civility'] = $request->civility;
        if ($request->has('mobile')) {
            $patient = $patient->where('mobile', $request->mobile);
            $dataPatient['mobile'] = $request->mobile;
        }
        if ($request->has('email')) {
            $patient = $patient->orWhere('email', $request->email);
            $dataPatient['email'] = $request->email;
        }


        if ($patient->doesntExist()) {
            $patient = Patient::create($dataPatient);
        } else {
            $patient = $patient->first();
        }
        $doctor = User::find($request->doctor_id);
        if (!$doctor) {
            return ResponseBuilder::error(500);
        }

        $request['patient_id'] = $patient->id;
        if ($request->has('type_id')) {
            $appointmentType = AppointmentType::find($request->type_id);
        } else {
            $appointmentType = AppointmentType::where([
                ['bookOnline', 1],
                ['isActive', 1],
                ['doctor_id', $doctor->id],
            ])->first();
            $request['type_id'] = $appointmentType->id;
        }
        if (!$appointmentType) {
            return ResponseBuilder::error(500);
            /*$appointmentType = AppointmentType::create([
                'name' => 'Réservation en ligne',
                'color' => '#CE6A6B',
                'isControle' => 0,
                'isDefault' => 0,
                'bookOnline' => 1,
                'isRemote' => 0,
                'doctor_id' => $doctor->id,
                'price' => null,
                'duration' => 30,
            ]);*/
        }

        if ($doctor->access_from && $doctor->access_to) {
            $start_date = Carbon::createFromTimestamp($request->start_date)->format('H:i:s');
            $end_date = Carbon::createFromTimestamp($request->end_date)->format('H:i:s');
            $doctorAccessFrom = Carbon::parse($doctor->access_from)->format('H:i:s');
            $doctorAccessTo = Carbon::parse($doctor->access_to)->format('H:i:s');
            // dd(Carbon::parse($request->start_date)->setTimezone('Africa/Casablanca')->format('H:i:s'));
            if (($start_date < $doctorAccessFrom) || ($end_date > $doctorAccessTo)) {
                return ResponseBuilder::asError(422)->withMessage('appointment_cannot_be_out_of_doctor_timing')->build();
            }
        } else {
            return ResponseBuilder::asError(422)->withMessage('doctor_active_duration_is_not_set')->build();
        }

        if (!$request->has('status')) {
            $request->merge(['status' => 'pending_confirmation']);
        }
        if (Appointment::where([
            ['patient_id', $patient->id], ['doctor_id', $doctor->id], ['status', 'pending_confirmation']
        ])->exists()) {
            return ResponseBuilder::error(428);
        }
        $appointment = new Appointment($request->except(['first_name', 'last_name', 'mobile', 'email', 'civility']));
        $appointment->isPaid = $appointmentType->price === 0;
        $appointment->teleconsultationIsPaid = $appointmentType->price === 0 && $appointmentType->isRemote;

        if ($appointment->save()) {
            $tenant_id = tenant('id');
            if ($appointmentType->prepaid) {
                $roomId = $this->generateRoomId($appointment->id, $tenant_id, $request->patient_id);
                if ($appointmentType->isRemote) {
                    $appointment->update(['teleconsultation' => $roomId, 'reference_payment' => $roomId]);
                } else {
                    $appointment->update(['reference_payment' => $roomId]);
                }
                $appointment->save();
                $this->sendMailBookOnlineAppointment($appointment);
            } elseif ($appointmentType->isRemote) {
                $roomId = $this->generateRoomId($appointment->id, $tenant_id, $request->patient_id);
                $appointment->update(['teleconsultation' => $roomId, 'reference_payment' => $roomId]);
                $appointment->save();
                $this->sendMailTeleconsultation($appointment);
            }
            return ResponseBuilder::success($this->toArray($appointment));
        }

        return ResponseBuilder::error(500);
    }

    /**
     * Send an email to confirm or cancel an appointment
     *
     * @param  CentralAppointment  $appointment
     *
     */
    public function sendMailBookOnlineAppointment(OnlineAppointment $appointment)
    {
        $tenantId = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
        $tenantHost = $cabinet->domain;
        $central_patient = CentralPatient::find($appointment->central_patient_id);
        $mail = $central_patient->email;
        if ($appointment->status === 'canceled' && $mail) {
            $doctor = User::find($appointment->doctor_id);
            $details = [
                'firstname' => $central_patient->first_name,
                'civility' => $central_patient->gender,
                'doctor' => 'Dr ' . $doctor->last_name . ' ' . $doctor->first_name,
                'appointment_date' => Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->isoFormat('LLLL'),
                'cabinet' => $cabinet->name,
                'address' => $cabinet->address,
                'city' => optional($cabinet->city)->name
            ];
            CancelationBookOnlineAppointmentMailJob::dispatch($mail, $details);
            return true;
        }
        if ($appointment->appointment_id) {
            $tenant_appointment = Appointment::find($appointment->appointment_id);
            if ($tenant_appointment) {
                $details = [
                    'firstname' => $tenant_appointment->patient->first_name,
                    'civility' => $tenant_appointment->patient->civility,
                    'doctor' => 'Dr ' . $tenant_appointment->doctor->last_name . ' ' . $tenant_appointment->doctor->first_name,
                    'appointment_date' => Carbon::createFromTimestamp($tenant_appointment->start_date)->locale('fr_FR')->isoFormat('LLLL'),
                    'cabinet' => $cabinet->name,
                    'address' => $cabinet->address,
                    'city' => optional($cabinet->city)->name
                ];

                if (App::environment('local')) {
                    $appUrl = env('APP_URL');
                } else {
                    $appUrl = $tenantHost;

                }
                if (!$tenant_appointment->isPaid && $tenant_appointment->type->prepaid && ($tenant_appointment->type->price > 0) && $mail) {
                    $details['url'] = 'https://' . $appUrl . '/cart/checkout/' . $tenant_appointment->teleconsultation;
                    TeleconsultationPaymentJob::dispatch($mail, $details);
                } elseif (!$tenant_appointment->type->prepaid && $tenant_appointment->type->isRemote && $mail) {
                    $details['url'] = 'https://' . $appUrl . '/teleconsultation/' . $tenant_appointment->teleconsultation;
                    TeleconsultationConfirmationMailJob::dispatch($mail, $details);
                } elseif ($tenant_appointment->status === 'planned' && $mail) {
                    ConfirmationBookOnlineAppointmentMailJob::dispatch($mail, $details);
                } elseif ($tenant_appointment->status === 'canceled' && $mail) {
                    CancelationBookOnlineAppointmentMailJob::dispatch($mail, $details);
                }
                return true;
            }
            return false;
        }
        return false;

    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/appointments/teleconsultation/{id}",
     *   summary="Setup Teleconsultation for the Doctor",
     *   tags={"Teleconsultation"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointment id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @param  Request  $request
     */
    public function SetupTeleconsultationDoctor($id, Request $request)
    {
        $rdv = null;
        try {
            $rdv = Appointment::find($id);
        } catch (Exception $e) {
            return $this->SetupTeleconsultationClient($id);
        }

        $tenant_id = tenant('id');
        $cabinet_domain = DB::connection('pgsql')->table('cabinets')->where('tenant_id', $tenant_id)->first()->domain;
        $user = User::find($request->user_id);
        $startRDV = Carbon::createFromTimestamp($rdv->start_date);
        $endRDV = Carbon::createFromTimestamp($rdv->end_date);

        $doctor = User::find($rdv->doctor_id);
        $now = Carbon::now();

        if ($now->between($startRDV->subMinutes(1), $endRDV) && $rdv->teleconsultationIsPaid) {
            // Required for all Twilio access tokens
            $twilioAccountSid = getenv('TWILIO_ACCOUNT_SID');
            $twilioApiKey = getenv('TWILIO_API_KEY');
            $twilioApiSecret = getenv('TWILIO_API_SECRET');

            $patient = $rdv->patient;
            $identity = $patient->first_name . ' ' . $patient->last_name . md5(Carbon::now());
            // The specific Room we'll allow the user to access
            $roomId = $rdv->teleconsultation;

            $token = new AccessToken(
                $twilioAccountSid,
                $twilioApiKey,
                $twilioApiSecret,
                3600,
                $identity
            );

            $videoGrant = new VideoGrant();
            $videoGrant->setRoom($roomId);

            $token->addGrant($videoGrant);

            $data = [
                "status" => "success",
                "type" => "doctor",
                "patient" => $identity,
                "cabinet" => $cabinet_domain,
                "birthdate" => $patient->birth_date,
                "date_start" => $startRDV->timestamp,
                "date_end" => $endRDV->timestamp,
                "rdv" => $id,
                "roomId" => $roomId,
                "token" => $token->toJWT()
            ];
        } else {

            if (!$rdv->teleconsultationIsPaid) {
                return $data = [
                    "status" => "not_paid",
                ];
            }

            if ($now < $startRDV) {
                return $data = [
                    "status" => "not_yet",
                    "dateRdv" => $startRDV->timestamp
                ];
            } else {
                return $data = [
                    "status" => "expired",
                ];
            }
        }

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/teleconsultation_patient/{roomId}",
     *   summary="Setup Teleconsultation for the Patient",
     *   tags={"Teleconsultation"},
     *
     *    @OA\Parameter(
     *         name="roomId",
     *         in="path",
     *         required=true,
     *         description="teleconsultation room id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param  int  $roomId
     * @param  Request  $request
     */
    public function SetupTeleconsultationClient($roomId)
    {
        $rdv = Appointment::firstWhere('teleconsultation', $roomId);

        if (!$rdv) {
            return ResponseBuilder::asError(404)->withMessage('teleconsultation not found')->build();
        }

        $id = $rdv->id;
        $tenant_id = tenant('id');
        $cabinet_domain = DB::connection('pgsql')->table('cabinets')->where('tenant_id', $tenant_id)->first()->domain;
        $doctor = User::find($rdv->doctor_id);

        $startRDV = Carbon::createFromTimestamp($rdv->start_date);
        $endRDV = Carbon::createFromTimestamp($rdv->end_date);

        $now = Carbon::now();

        if ($now->between($startRDV->subMinutes(1), $endRDV) && $rdv->teleconsultationIsPaid) {
            // Required for all Twilio access tokens
            $twilioAccountSid = getenv('TWILIO_ACCOUNT_SID');
            $twilioApiKey = getenv('TWILIO_API_KEY');
            $twilioApiSecret = getenv('TWILIO_API_SECRET');

            $patient = $rdv->patient;
            $identity = $patient->first_name . ' ' . $patient->last_name . md5(Carbon::now());
            // The specific Room we'll allow the user to access
            $roomId = $rdv->teleconsultation;

            $token = new AccessToken(
                $twilioAccountSid,
                $twilioApiKey,
                $twilioApiSecret,
                3600,
                $identity
            );

            $videoGrant = new VideoGrant();
            $videoGrant->setRoom($roomId);

            $token->addGrant($videoGrant);

            $data = [
                "status" => "success",
                "type" => "patient",
                "patient" => $identity,
                "cabinet" => $cabinet_domain,
                "doctor" => $doctor->first_name . ' ' . $doctor->last_name,
                "birthdate" => $patient->birth_date,
                "date_start" => $startRDV->timestamp,
                "date_end" => $endRDV->timestamp,
                "rdv" => $id,
                "roomId" => $roomId,
                "token" => $token->toJWT()
            ];
        } else {

            if (!$rdv->teleconsultationIsPaid) {
                return $data = [
                    "status" => "not_paid",
                ];
            }

            if ($now < $startRDV) {
                return $data = [
                    "status" => "not_yet",
                    "dateRdv" => $startRDV->timestamp
                ];
            } else {
                return $data = [
                    "status" => "expired",
                ];
            }
        }

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/appointments/teleconsultation/v2/{id}",
     *   summary="Setup Teleconsultation with Zoom for the Doctor ",
     *   tags={"Teleconsultation"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointment id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @param  Request  $request
     */
    public function SetupTeleconsultationZoomDoctor($id, Request $request)
    {
        $rdv = Appointment::find($id);
        if (!$rdv) {
            return ResponseBuilder::asError(404)->withMessage('teleconsultation not found')->build();
        }


        $tenant_id = tenant('id');
        $cabinet_domain = DB::connection('pgsql')->table('cabinets')->where('tenant_id', $tenant_id)->first()->domain;
        $startRDV = Carbon::createFromTimestamp($rdv->start_date);
        $endRDV = Carbon::createFromTimestamp($rdv->end_date);

        $doctor = User::find($rdv->doctor_id);
        $now = Carbon::now();

        if ($now->between($startRDV->subMinutes(1), $endRDV) && $rdv->teleconsultationIsPaid) {

            $patient = $rdv->patient;
            $identity = $patient->first_name . ' ' . $patient->last_name . md5(Carbon::now());
            // The specific Room we'll allow the user to access
            $roomId = $rdv->teleconsultation;
            /*// Required for all Twilio access tokens
            $twilioAccountSid = getenv('TWILIO_ACCOUNT_SID');
            $twilioApiKey = getenv('TWILIO_API_KEY');
            $twilioApiSecret = getenv('TWILIO_API_SECRET');

            $patient = $rdv->patient;
            $identity = $patient->first_name . ' ' . $patient->last_name . md5(Carbon::now());
            // The specific Room we'll allow the user to access
            $roomId = $rdv->teleconsultation;

            $token = new AccessToken(
                $twilioAccountSid,
                $twilioApiKey,
                $twilioApiSecret,
                3600,
                $identity
            );

            $videoGrant = new VideoGrant();
            $videoGrant->setRoom($roomId);

            $token->addGrant($videoGrant);*/

            $data = [
                "status" => "success",
                "type" => "doctor",
                "patient" => $patient->first_name . ' ' . $patient->last_name,
                "cabinet" => $cabinet_domain,
                "doctor" => $doctor->first_name . ' ' . $doctor->last_name,
                "birthdate" => $patient->birth_date,
                "date_start" => $startRDV->timestamp,
                "date_end" => $endRDV->timestamp,
                "rdv" => $id,
                "session_name" => $roomId,

            ];
        } else {

            if (!$rdv->teleconsultationIsPaid) {
                $data = [
                    "status" => "not_paid",
                ];
            } elseif ($now < $startRDV) {
                $data = [
                    "status" => "not_yet",
                    "dateRdv" => $startRDV->timestamp
                ];
            } else {
                $data = [
                    "status" => "expired",
                ];
            }

        }

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/appointments/teleconsultation/generate/v2/{id}",
     *   summary="Generate Zoom Token  for the Doctor ",
     *   tags={"Teleconsultation"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointment id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @param  Request  $request
     */
    public function generateTokenZoomDoctor($id, Request $request)
    {
        $rdv = Appointment::find($id);
        if (!$rdv) {
            return ResponseBuilder::asError(404)->withMessage('teleconsultation not found')->build();
        }
        if ($rdv && $rdv->type_id) {
            $appointmentType = AppointmentType::find($rdv->type_id);
            if ($appointmentType && $appointmentType->isRemote) {
                if (!TeleconsultationLimitHelper::canConsume($appointmentType->duration)) {
                    return ResponseBuilder::asError(403)
                        ->withMessage('exceeding_limit_authorized_teleconsultation')
                        ->build();
                }
            }
        }

        $tenant_id = tenant('id');
        $cabinet_domain = DB::connection('pgsql')->table('cabinets')->where('tenant_id', $tenant_id)->first()->domain;
        $startRDV = Carbon::createFromTimestamp($rdv->start_date);
        $endRDV = Carbon::createFromTimestamp($rdv->end_date);
        $doctor = User::find($rdv->doctor_id);
        $now = Carbon::now();

        if ($now->between($startRDV->subMinutes(1), $endRDV) && $rdv->teleconsultationIsPaid) {

            $patient = $rdv->patient;
            $identity = substr($doctor->first_name . ' ' . $doctor->last_name . md5(Carbon::now()), 0, 36);
            // The specific Room we'll allow the user to access
            $session_name = $rdv->teleconsultation;


            $iat = time();
            $exp = (40 * 60 * 2) + $iat;

            $header = [
                'alg' => 'HS256',
                'typ' => 'JWT'
            ];

            $payload = [
                'app_key' => env('ZOOM_VIDEO_SDK_KEY'),
                'role_type' => 1,
                'tpc' => $session_name,
                'version' => 1,
                'iat' => $iat,
                'exp' => $exp,
                'user_identity' => $identity ?? null,
                'session_key' => $validatedData['sessionKey'] ?? null,
                'geo_regions' => isset($validatedData['geoRegions']) ? implode(',',
                    $validatedData['geoRegions']) : null,
                'cloud_recording_option' => $validatedData['cloudRecordingOption'] ?? null,
                'cloud_recording_election' => $validatedData['cloudRecordingElection'] ?? null,
                'audio_compatible_mode' => $validatedData['audioCompatibleMode'] ?? null,
            ];

            $base64UrlHeader = $this->base64UrlEncode(json_encode($header));
            $base64UrlPayload = $this->base64UrlEncode(json_encode($payload));
            $signature = $this->sign("$base64UrlHeader.$base64UrlPayload", env('ZOOM_VIDEO_SDK_SECRET'));

            $jwt = "$base64UrlHeader.$base64UrlPayload.$signature";
            $data = [
                "status" => "success",
                "type" => "doctor",
                "patient" => $identity,
                "cabinet" => $cabinet_domain,
                "birthdate" => $patient->birth_date,
                "date_start" => $startRDV->timestamp,
                "date_end" => $endRDV->timestamp,
                "rdv" => $id,
                "sessionName" => $session_name,
                "signature" => $jwt

            ];
        } else {

            if ($now < $startRDV) {
                $data = [
                    "status" => "not_yet",
                    "dateRdv" => $startRDV->timestamp
                ];
            } else {
                $data = [
                    "status" => "expired",
                ];
            }

        }

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    private function base64UrlEncode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function sign($data, $secret)
    {
        return $this->base64UrlEncode(hash_hmac('sha256', $data, $secret, true));
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/teleconsultation_patient/v2/{session_name}",
     *   summary="Setup Teleconsultation for the Patient",
     *   tags={"Teleconsultation"},
     *
     *    @OA\Parameter(
     *         name="roomId",
     *         in="path",
     *         required=true,
     *         description="teleconsultation sessnion Name"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param  Request  $request
     */
    public function SetupTeleconsultationZoomClient($session_name)
    {
        $rdv = Appointment::firstWhere('teleconsultation', $session_name);

        if (!$rdv) {
            return ResponseBuilder::asError(404)->withMessage('teleconsultation not found')->build();
        }
        $tenant_id = tenant('id');
        $cabinet_domain = DB::connection('pgsql')->table('cabinets')->where('tenant_id', $tenant_id)->first()->domain;
        $doctor = User::find($rdv->doctor_id);

        $startRDV = Carbon::createFromTimestamp($rdv->start_date);
        $endRDV = Carbon::createFromTimestamp($rdv->end_date);

        $now = Carbon::now();

        if ($now->between($startRDV->subMinutes(1), $endRDV) && $rdv->teleconsultationIsPaid) {
            $patient = $rdv->patient;
            $roomId = $rdv->teleconsultation;

            $data = [
                "status" => "success",
                "type" => "patient",
                "patient" => $patient->first_name . ' ' . $patient->last_name,
                "cabinet" => $cabinet_domain,
                "doctor" => $doctor->first_name . ' ' . $doctor->last_name,
                "birthdate" => $patient->birth_date,
                "date_start" => $startRDV->timestamp,
                "date_end" => $endRDV->timestamp,
                "rdv" => $rdv->id,
                "session_name" => $roomId,

            ];
        } else {

            if (!$rdv->teleconsultationIsPaid) {
                $data = [
                    "status" => "not_paid",
                ];
            } elseif ($now < $startRDV) {
                $data = [
                    "status" => "not_yet",
                    "dateRdv" => $startRDV->timestamp
                ];
            } else {
                $data = [
                    "status" => "expired",
                ];
            }
        }

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/teleconsultation_patient/generate/v2/{session_name}",
     *   summary="Generate Zoom token for the patient ",
     *   tags={"Teleconsultation"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="session_name"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     *
     * @param  Request  $request
     */
    public function generateTokenZoomPatient($session_name, Request $request)
    {
        $rdv = Appointment::firstWhere('teleconsultation', $session_name);
        if (!$rdv) {
            return ResponseBuilder::asError(404)->withMessage('teleconsultation not found')->build();
        }

        $tenant_id = tenant('id');
        $cabinet_domain = DB::connection('pgsql')->table('cabinets')->where('tenant_id', $tenant_id)->first()->domain;
        $startRDV = Carbon::createFromTimestamp($rdv->start_date);
        $endRDV = Carbon::createFromTimestamp($rdv->end_date);
        $doctor = User::find($rdv->doctor_id);
        $now = Carbon::now();

        if ($now->between($startRDV->subMinutes(1), $endRDV) && $rdv->teleconsultationIsPaid) {

            $patient = $rdv->patient;
            $identity = substr($patient->first_name . ' ' . $patient->last_name . md5(Carbon::now()), 0, 36);
            // The specific Room we'll allow the user to access
            $session_name = $rdv->teleconsultation;

            //$validatedData = $request->validate($this->validator);

            $iat = time();
            $exp = (40 * 60 * 2) + $iat;

            $header = [
                'alg' => 'HS256',
                'typ' => 'JWT'
            ];

            $payload = [
                'app_key' => env('ZOOM_VIDEO_SDK_KEY'),
                'role_type' => 0,
                'tpc' => $session_name,
                'version' => 1,
                'iat' => $iat,
                'exp' => $exp,
                'user_identity' => $identity ?? null,
                'session_key' => $validatedData['sessionKey'] ?? null,
                'geo_regions' => isset($validatedData['geoRegions']) ? implode(',',
                    $validatedData['geoRegions']) : null,
                'cloud_recording_option' => $validatedData['cloudRecordingOption'] ?? null,
                'cloud_recording_election' => $validatedData['cloudRecordingElection'] ?? null,
                'audio_compatible_mode' => $validatedData['audioCompatibleMode'] ?? null,
            ];

            $base64UrlHeader = $this->base64UrlEncode(json_encode($header));
            $base64UrlPayload = $this->base64UrlEncode(json_encode($payload));
            $signature = $this->sign("$base64UrlHeader.$base64UrlPayload", env('ZOOM_VIDEO_SDK_SECRET'));

            $jwt = "$base64UrlHeader.$base64UrlPayload.$signature";
            $data = [
                "status" => "success",
                "type" => "patient",
                "patient" => $patient->first_name . ' ' . $patient->last_name,
                "cabinet" => $cabinet_domain,
                "doctor" => $doctor->first_name . ' ' . $doctor->last_name,
                "birthdate" => $patient->birth_date,
                "date_start" => $startRDV->timestamp,
                "date_end" => $endRDV->timestamp,
                "rdv" => $rdv->id,
                "session_name" => $session_name,
                "signature" => $jwt

            ];
        } else {

            if (!$rdv->teleconsultationIsPaid) {
                $data = [
                    "status" => "not_paid",
                ];
            } elseif ($now < $startRDV) {
                $data = [
                    "status" => "not_yet",
                    "dateRdv" => $startRDV->timestamp
                ];
            } else {
                $data = [
                    "status" => "expired",
                ];
            }

        }

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Patch(
     *   path="/api/tenant/appointments/validate/{id}",
     *   summary="Validate booked online appointment Agenda",
     *   tags={"Agenda"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointment id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Agenda object",
     *         @OA\JsonContent(ref="#/components/schemas/AppointmentRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function validateBookedOnlineAppointment($id, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $appointmentOnline = OnlineAppointment::find($id);
        $appointmentType = AppointmentType::find($appointmentOnline->type_appointment_id);
        if ($appointmentType && $appointmentType->isRemote) {
            if (!TeleconsultationLimitHelper::canConsume($appointmentType->duration)) {
                return ResponseBuilder::asError(403)
                    ->withMessage('exceeding_limit_authorized_teleconsultation')
                    ->build();
            }
        }
        $central_patient = CentralPatient::find($appointmentOnline->central_patient_id);
        if ($appointmentOnline) {
            if ($appointmentOnline->is_booked_for_other) {
                $patient = Patient::where([
                    ['first_name', $appointmentOnline->contact_first_name],
                    ['last_name', $appointmentOnline->contact_last_name],
                ])->first();
            } else {
                $patient = Patient::where([
                    ['first_name', $central_patient->first_name],
                    ['last_name', $central_patient->last_name],
                    ['email', $central_patient->email]
                ])->first();
            }


            if ($patient === null) {
                $patient = new Patient();
                $patient->first_name = $appointmentOnline->is_booked_for_other ? $appointmentOnline->contact_first_name : $central_patient->first_name;
                $patient->last_name = $appointmentOnline->is_booked_for_other ? $appointmentOnline->contact_last_name : $central_patient->last_name;
                $patient->email = $appointmentOnline->is_booked_for_other ? $appointmentOnline->contact_email : $central_patient->email;
                $patient->mobile = $appointmentOnline->is_booked_for_other ? $appointmentOnline->contact_mobile : $central_patient->mobile;
                $patient->city = $central_patient->city ?? null;
                $patient->civility =  $central_patient->gender;
                $patient->birth_date = $central_patient->birth_date ?? null;
                $patient->save();
            } else {
                $patient->mobile = $appointmentOnline->is_booked_for_other ? $appointmentOnline->contact_mobile : $central_patient->mobile;
                if (!$patient->birth_date) {
                    $patient->birth_date = $central_patient->birth_date ?? null;
                }
                $patient->save();
            }
            //create patient contact
            if ($patient && $appointmentOnline->is_booked_for_other) {
                $patient_contact = new PatientContact();
                $patient_contact->first_name = $central_patient->first_name;
                $patient_contact->last_name = $central_patient->last_name;
                $patient_contact->mobile = $central_patient->mobile;
                $patient_contact->email = $central_patient->email;
                $patient_contact->patient_id = $patient->id;
                $patient_contact->family_relations = $appointmentOnline->other_family_relations;
                $patient_contact->save();
            }
            $appointmentOnline->status = 'planned';

            //Create new tenant appointment
            $appointment = new Appointment();
            $appointment->doctor_id = $appointmentOnline->doctor_id;
            $appointment->type_id = $appointmentOnline->type_appointment_id;
            $appointment->patient_id = $patient->id;
            $appointment->start_date = $appointmentOnline->start_date;
            $appointment->end_date = $appointmentOnline->end_date;
            $appointment->status = 'planned';
            $appointment->is_booked_from_website = true;
            $tenant_id = tenant('id');
            if ($appointment->save()) {

                $appointmentType = AppointmentType::find($appointment->type_id);
                if ($appointmentType->prepaid) {
                    $roomId = $this->generateRoomId($appointment->id, $tenant_id, $request->patient_id);
                    if ($appointmentType->isRemote) {
                        $appointment->update(['teleconsultation' => $roomId, 'reference_payment' => $roomId]);
                    } else {
                        $appointment->update(['reference_payment' => $roomId]);
                    }

                } elseif ($appointmentType->isRemote) {
                    $roomId = $this->generateRoomId($appointment->id, $tenant_id, $request->patient_id);
                    $appointment->update(['teleconsultation' => $roomId, 'reference_payment' => $roomId]);
                    $appointment->teleconsultationIsPaid = true;

                }
                $appointmentOnline->appointment_id = $appointment->id;
            }
            $appointmentOnline->save();
            $central_appointment = CentralAppointment::find($appointmentOnline->central_appointment_id);
            if ($central_appointment) {

                $central_appointment->status = 'planned';
                $central_appointment->save();
                if (!$appointment->patient->hasFcmToken()) {
                    updateConsumptionSMSBooking($tenant_id);
                }
            }
            if ($central_appointment) {
                if (!$this->sendMailBookOnlineAppointment($appointmentOnline)) {
                    return ResponseBuilder::asSuccess(200)->withData($appointmentOnline->toArray())->withMessage('mail_not_sent')->build();
                }
                return ResponseBuilder::asSuccess(200)->withData($appointmentOnline->toArray())->withMessage('mail_sent')->build();
            }
        }
        return ResponseBuilder::asError(404)->withMessage('appointment not found')->build();

    }


    /**
     *
     * @OA\Patch (
     *   path="/api/tenant/appointments/canceled/{id}",
     *   summary="canceled booked online appointment Agenda",
     *   tags={"Agenda"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointment id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Agenda object",
     *         @OA\JsonContent(ref="#/components/schemas/AppointmentRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     * @throws GuzzleException
     */
    public function canceledBookedOnlineAppointment($id, Request $request)
    {
        $appointment = OnlineAppointment::find($id);
        if ($appointment) {
            $appointment->status = 'canceled';
            $appointment->reason_for_delete = 'doctor';
            $appointment->save();
            $central_appointment = CentralAppointment::find($appointment->central_appointment_id);
            if ($central_appointment) {
                $central_appointment->status = 'canceled';
                $central_appointment->reason_for_delete = 'doctor';
                $central_appointment->save();
            }
            $central_patient = CentralPatient::find($appointment->central_patient_id);
            if (!$this->sendMailBookOnlineAppointment($appointment)) {
                return ResponseBuilder::asSuccess(200)->withData($appointment->toArray())->withMessage('mail_not_sent')->build();
            }
            if (!$central_patient->fcm_token) {
                $phone = validatingMoroccoPhoneNumber($central_patient->mobile);
                updateConsumptionSMSBooking(tenant('id'));
                if ($phone && $appointment->status === 'canceled' && Carbon::now()->getTimestamp() < $appointment->start_date) {
                    $tenantId = tenant('id');
                    $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
                    try {
                        if ($appointment->doctor->is_sms_ar) {
                            $message = " إلغاء الموعد المقرر مع @@@@ يوم " . Carbon::createFromTimestamp($appointment->start_date)->locale('ar_MA')->isoFormat('LLLL');
                            $message = str_replace('@@@@', $cabinet->name, $message);
                            bulkSMSService($phone, $message);
                        }

                        if ($appointment->doctor->is_sms_fr) {
                            $message = "Docdialy : RDV annulé avec " . $cabinet->name . " le " . Carbon::createFromTimestamp($appointment->start_date)->locale('fr_FR')->isoFormat('LLLL');
                            bulkSMSService($phone, $message);
                        }
                    } catch (GuzzleException $e) {
                        return ResponseBuilder::asSuccess(200)->withData($appointment->toArray())->withMessage('sms_not_sent')->build();
                    }
                    try {
                        Log::channel('bulksms')->info('tenant :' . $tenantId . ' - message sent to ' . $phone . ' - message  : ' . $message);
                    } catch (Exception $e) {

                    }
                }
            }

            return ResponseBuilder::asSuccess(200)->withData($appointment->toArray())->withMessage('mail_sent')->build();

        } else {
            return ResponseBuilder::asError(404)->withMessage('appointment_not_found')->build();
        }
    }

    /**
     *
     *
     * @OA\Get(
     *   path="/api/tenant/appointments",
     *   summary="get global Appointments Agenda",
     *   tags={"Agenda"},
     *
     *    @OA\Parameter(
     *         name="doctor_id",
     *         in="query",
     *         required=true,
     *         description="doctor id"
     *     ),
     *   @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         required=true,
     *         description="start_date"
     *     ),
     *   @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         required=true,
     *         description="end_date"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getGlobalAppointments(Request $request)
    {
        $agenda = [];

        $rules = [
            'doctor_id' => 'required',
            'start_date' => 'required|numeric',
            'end_date' => 'required|numeric',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if ($request->doctor_id === 'all') {
            $activeDoctors = User::where('active', true)->get()->pluck('id');
            $appointments = Appointment::whereBetween('start_date',
                [$request->start_date, $request->end_date])->whereIn('doctor_id', $activeDoctors)->whereIn('status',
                ["planned", "waiting_room", "in_consultation", "finished"])->get();
            //$appointments = Appointment::whereBetween('start_date', [$request->start_date, $request->end_date])->whereIn('doctor_id', $activeDoctors)->get();
        } else {
            //$appointments = Appointment::whereBetween('start_date', [$request->start_date, $request->end_date])->where('doctor_id', $request->doctor_id)->get();
            $appointments = Appointment::whereBetween('start_date',
                [$request->start_date, $request->end_date])->where('doctor_id', $request->doctor_id)->whereIn('status',
                ["planned", "waiting_room", "in_consultation", "finished"])->get();
        }
        if ($appointments) {
            foreach ($appointments as $appointment) {
                $agenda[] = $this->toArray($appointment);
            }
            return ResponseBuilder::success($agenda);
        }
        return ResponseBuilder::success([]);
    }

    /**
     *
     *
     * @OA\Get(
     *   path="/api/tenant/bookonline",
     *   summary="get global book online Appointments Agenda with pagination",
     *   tags={"Agenda"},
     *
     *    @OA\Parameter(
     *         name="doctor_id",
     *         in="query",
     *         required=true,
     *         description="doctor id"
     *     ),
     *   @OA\Parameter(
     *         name="patient",
     *         in="query",
     *         required=false,
     *         description="searched patient"
     *     ),
     *   @OA\Parameter(
     *         name="status",
     *         in="query",
     *         required=false,
     *         description="canceled,planned,expired,pending default pending"
     *     ),
     *   @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         required=false,
     *         description="start_date"
     *     ),
     *   @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         required=false,
     *         description="end_date"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getGlobalBookOnlineAppointments(Request $request)
    {

        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $agenda = [];
        $doctor_id = $request->query('doctor_id', 'all');
        $rules = [
            'status' => 'in:pending,canceled,planned,expired',
            'start_date' => 'numeric|lt:end_date',
            'end_date' => 'numeric|gt:start_date',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $status = $request->status ?? $request->query('status', 'pending');
        $this->checkExpiredRDVs();
        $appointments = OnlineAppointment::query()
            ->whereHas('type', function ($query) {
                $query->where('bookOnline', true);
            })
            ->where('status', $status);

        if ($request->has('start_date') && $request->has('end_date')) {
            $appointments = $appointments->whereBetween('start_date', [$request->start_date, $request->end_date]);
        }
        if ($doctor_id !== 'all') {
            $appointments = $appointments->where('doctor_id', $doctor_id);
        }
        if ($request->has('patient')) {
            $appointments = $appointments->where(
                DB::raw("CONCAT(first_name, ' ',last_name)"),
                'ILIKE',
                "%" . $request->patient . "%"
            );
        }

        $appointments = $appointments->orderBy($order_by, $order)->get();
        if ($appointments) {
            foreach ($appointments as $appointment) {
                $agenda[] = [
                    'id' => $appointment->id,
                    'patient' => ($appointment->central_patient->first_name ?? "") . ' ' . ($appointment->central_patient->last_name ?? ""),
                    'another_person' => $appointment->is_booked_for_other ? ($appointment->first_name ?? "") . ' ' . ($appointment->last_name ?? "") : null,
                    'is_booked_for_other' => $appointment->is_booked_for_other,
                    'other_family_relations' => $appointment->is_booked_for_other ? $appointment->other_family_relations : null,
                    'gender' => $appointment->gender,
                    'phone' => $appointment->is_booked_for_other ? $appointment->contact_mobile : $appointment->mobile,
                    'type_id' => $appointment->type_appointment_id,
                    'type' => $appointment->type_appointment_label,
                    'doctor_id' => $appointment->doctor_id,
                    'doctor' => $appointment->doctor_id ? $appointment->doctor->first_name . ' ' . $appointment->doctor->last_name : "",
                    'start_date' => $appointment->start_date,
                    'end_date' => $appointment->end_date,
                    'status' => $appointment->status,
                    'isRemote' => $appointment->type->isRemote ?? null,
                    'isAtHome' => $appointment->type->isAtHome ?? null,
                    'isControle' => $appointment->type->isControle ?? null,
                    'prepaid' => $appointment->type->prepaid ?? null,
                    'color' => $appointment->type->color ?? null,
                    'isPrepaid' => $appointment->type->prepaid ?? null,
                    'cancellation_reason' => $appointment->reason_for_delete,
                ];
            }
            $agenda = $this->paginate($agenda, $offset, $page);
            $data = array_merge($agenda->toArray(), ['order_by' => $order_by, 'order' => $order]);
            return ResponseBuilder::success($data);
        }
        return ResponseBuilder::success([]);
    }

    public function checkExpiredRDVs()
    {
        $onlineAppointments = OnlineAppointment::where('status', 'pending')->where('start_date', '<=',
            Carbon::now()->timestamp)->get();
        foreach ($onlineAppointments as $appointment) {
            $appointment->status = 'expired';
            $appointment->save();
            $central_appointment = CentralAppointment::find($appointment->central_appointment_id);
            if ($central_appointment) {
                $central_appointment->status = 'expired';
                $central_appointment->save();
            }
        }
    }

    /**
     *
     *
     * @OA\Get(
     *   path="/api/myprisme/appointments",
     *   summary="get global Appointments Agenda for myPrisme website",
     *   tags={"Agenda"},
     *
     *    @OA\Parameter(
     *         name="doctor_id",
     *         in="query",
     *         required=true,
     *         description="doctor id"
     *     ),
     *   @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         required=true,
     *         description="start_date"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param  Request  $request
     */
    public function getOpenGlobalAppointments(Request $request)
    {

        if (!check_subscription_offer()) {
            return ResponseBuilder::success([]);
        }
        if (checkConsumptionPatient()) {
            return ResponseBuilder::success([]);
        }

        $rules = [
            'doctor_id' => 'required',
            'start_date' => 'required|numeric',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $doctor = User::find($request->doctor_id);
        if ($doctor) {
            $agenda = [];
            $appointmentType = AppointmentType::where([
                ['bookOnline', 1],
                ['isActive', 1],
                ['doctor_id', $request->doctor_id]
            ])->first();
            if ($appointmentType) {
                $timeSlote = [];
                $i = 0;
                $selectedDate = Carbon::createFromTimestamp($request->start_date)->format('d-m-Y');
                $startedTime = Carbon::createFromTimestamp(strtotime("$selectedDate $doctor->access_from"));
                while ($startedTime <= Carbon::now()) {
                    $startedTime->addMinutes($appointmentType->duration);
                }
                $endedTime = Carbon::createFromTimestamp(strtotime("$selectedDate $doctor->access_to"))->subMinutes($appointmentType->duration);
                while ($startedTime <= $endedTime) {
                    $slot_start_time = (int) $startedTime->getTimestamp();
                    $slot_end_time = (int) $startedTime->addMinutes($appointmentType->duration)->getTimestamp();
                    $appointments = Appointment::where('doctor_id', $doctor->id)->whereBetween('start_date',
                        [$slot_start_time, $slot_end_time - 1]);
                    if (!$appointments->first()) {
                        $timeSlote[$i]['slot_start_time'] = $slot_start_time;
                        //$timeSlote[$i]['slot_start_time'] = Carbon::createFromTimestamp($slot_start_time)->toISOString();
                        //$timeSlote[$i]['slot_end_time'] =  Carbon::createFromTimestamp($slot_end_time)->toISOString();
                        $timeSlote[$i]['slot_end_time'] = $slot_end_time;
                        $i++;
                    }
                }
                if ($timeSlote) {
                    $agenda['access_from'] = $doctor->access_from;
                    $agenda['access_to'] = $doctor->access_to;
                    $agenda['type_id'] = $appointmentType->id;
                    $agenda['time_slots'] = $timeSlote;
                    return ResponseBuilder::success($agenda);
                }
            }
        }

        return ResponseBuilder::success([]);
    }

    /**
     *
     *
     * @OA\Get(
     *   path="/api/tenant/appointments/today",
     *   summary="get Current Appointments Agenda by status",
     *   tags={"Agenda"},
     *
     *     @OA\Parameter(
     *         name="doctor_id",
     *         in="query",
     *         required=true,
     *         description="doctor id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getCurrentAppointments(Request $request)
    {
        $rules = [
            'doctor_id' => 'required',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $agenda = [];
        $status = ["planned", "waiting_room", "in_consultation", "canceled", "finished"];
        foreach ($status as $s) {

            $agenda[$s] = $this->getCurrentRDVStatus($s, $request->doctor_id);
        }

        return ResponseBuilder::success($agenda);
    }

    public function getCurrentRDVStatus($status, $doctor_id)
    {
        $beginOfDay = Datetime::createFromFormat('Y-m-d H:i:s',
            (new DateTime())->format('Y-m-d 00:00:00'))->getTimestamp();
        $endOfDay = DateTime::createFromFormat('Y-m-d H:i:s',
            (new DateTime())->format('Y-m-d 23:59:59'))->getTimestamp();

        $appointments = Appointment::whereHas('patient', function ($query) {
            return $query->whereNull('deleted_at');
        });

        if ($doctor_id == 'all') {
            $appointments = $appointments->whereBetween('start_date', [$beginOfDay, $endOfDay])->where([
                ['status', $status]
            ])->get();
        } else {
            $appointments = $appointments->whereBetween('start_date', [$beginOfDay, $endOfDay])->where([
                ['doctor_id', $doctor_id],
                ['status', $status]
            ])->get();
        }

        $agenda = [];
        $agenda['appointments'] = [];
        $agenda['count'] = 0;
        if ($appointments) {
            foreach ($appointments as $appointment) {
                $agenda['appointments'][] = $this->toArray($appointment);
                $agenda['count']++;
            }
        }

        return $agenda;
    }

    /**
     *
     *
     * @OA\Get(
     *   path="/api/tenant/appointments/count",
     *   summary="get Current Count Appointments Agenda by status",
     *   tags={"Agenda"},
     *
     *     @OA\Parameter(
     *         name="doctor_id",
     *         in="query",
     *         required=true,
     *         description="doctor id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getCurrentCountStatusAppointments(Request $request)
    {

        $rules = [
            'doctor_id' => 'required',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $agenda = [];
        $count = [];
        $status = ["planned", "waiting_room", "in_consultation", "canceled", "finished"];
        foreach ($status as $s) {
            $count = $this->getCurrentRDVStatus($s, $request->doctor_id);
            $agenda[$s] = $count['count'];
        }

        return ResponseBuilder::success($agenda);
    }

    /*
     * List appointments around a specific duration.
     * @param Request $request
     */

    /**
     *
     *
     * @OA\Get(
     *   path="/api/tenant/appointments/month/count",
     *   summary="get Count Appointments of  month",
     *   tags={"Agenda"},
     *
     *     @OA\Parameter(
     *         name="doctor_id",
     *         in="query",
     *         required=true,
     *         description="doctor id",
     *      example="1"
     *     ),
     *     @OA\Parameter(
     *         name="month",
     *         in="query",
     *         required=true,
     *         description="month",
     *         example="02/2020"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getCountAppointmentsByMonth(Request $request)
    {

        $rules = [
            'doctor_id' => 'required',
            'month' => 'required'
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $s = explode('/', $request->month);

        $dt = Carbon::parse($s[1] . '-' . $s[0] . '-1');
        //dd($dt);
        $monthRDVs = [];
        for ($i = 1; $i <= $dt->daysInMonth; $i++) {

            $beginOfDay = Datetime::createFromFormat('Y-m-d H:i:s',
                (new DateTime($s[1] . '-' . $s[0] . '-' . $i))->format('Y-m-d 00:00:00'))->getTimestamp();
            $endOfDay = DateTime::createFromFormat('Y-m-d H:i:s',
                (new DateTime($s[1] . '-' . $s[0] . '-' . $i))->format('Y-m-d 23:59:59'))->getTimestamp();
            $monthRDVs[($i < 10) ? '0' . $i . '/' . $request->month : $i . '/' . $request->month] = $this->getCountRDVs($beginOfDay,
                $endOfDay, $request->doctor_id);
        }

        return ResponseBuilder::success($monthRDVs);
    }

    public function getCountRDVs($star_date, $end_date, $doctor_id)
    {
        $count = Appointment::whereBetween('start_date', [$star_date, $end_date])->where([
            ['doctor_id', $doctor_id]
        ])->count();

        return $count;
    }

    /**
     *
     *
     * @OA\Get(
     *   path="/api/tenant/appointments/day",
     *   summary="get global Appointments Agenda",
     *   tags={"Agenda"},
     *
     *    @OA\Parameter(
     *         name="doctor_id",
     *         in="query",
     *         required=true,
     *         description="doctor id"
     *     ),
     *   @OA\Parameter(
     *         name="day",
     *         in="query",
     *         required=true,
     *         description="day"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getAppointmentsPerDay(Request $request)
    {
        $rules = [
            'doctor_id' => 'required',
            'day' => 'required',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $day = explode('/', $request->day);
        $beginOfDay = Datetime::createFromFormat('Y-m-d H:i:s',
            (new DateTime($day[2] . '-' . $day[1] . '-' . $day[0]))->format('Y-m-d 00:00:00'))->getTimestamp();
        $endOfDay = DateTime::createFromFormat('Y-m-d H:i:s',
            (new DateTime($day[2] . '-' . $day[1] . '-' . $day[0]))->format('Y-m-d 23:59:59'))->getTimestamp();

        $agenda = [];
        $appointments = Appointment::whereBetween('start_date', [$beginOfDay, $endOfDay])->where('doctor_id',
            $request->doctor_id)->get();
        if ($appointments) {
            foreach ($appointments as $appointment) {
                $agenda[] = $this->toArray($appointment);
            }
            return ResponseBuilder::success($agenda);
        }
        return ResponseBuilder::success([]);
    }

    public function getAppointmentsFreeSlots(Request $request)
    {
        $rules = [
            'doctor_id' => 'required',
            'start_date' => 'required|numeric',
            'end_date' => 'numeric',
            'range' => 'numeric',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $agenda = [
            'appointmentsBefore' => [],
            'appointmentsAfter' => [],
            'appointmentsAvailable' => []
        ];

        $doctorId = $request->get('doctor_id', 'all');
        $range = $request->get('range', 3);
        $startDate = Carbon::createFromTimestamp($request->start_date);
        $endDate = Carbon::createFromTimestamp($request->end_date);
        $beforeStartDate = $startDate->copy()->subHours($range)->getTimestamp();
        $afterStartDate = $startDate->copy()->addHours($range)->getTimestamp();

        $appointmentsBeforeDates = [$beforeStartDate, $startDate->getTimestamp()];
        $appointmentsAfterDates = [$startDate->getTimestamp() + 1, $afterStartDate];
        $appointmentsAvailableDates = [$beforeStartDate, $afterStartDate];

        $appointmentsBefore = Appointment::whereBetween('start_date', $appointmentsBeforeDates)->orderBy('start_date');
        $appointmentsAfter = Appointment::whereBetween('start_date', $appointmentsAfterDates)->orderBy('start_date');

        if ($doctorId !== 'all') {
            $appointmentsBefore = Appointment::whereBetween('start_date', $appointmentsBeforeDates)->where('doctor_id',
                $request->doctor_id);
            $appointmentsAfter = Appointment::whereBetween('start_date', $appointmentsAfterDates)->where('doctor_id',
                $request->doctor_id);
        }

        $appointmentsBeforeList = $appointmentsBefore->get();
        $countList = count($appointmentsBeforeList);
        if ($countList > 0) {
            if ($beforeStartDate <= $appointmentsBeforeList[0]->start_date) {
                $agenda['appointmentsAvailable'][] = [$beforeStartDate, $appointmentsBeforeList[0]->start_date];
            }

            for ($i = 0; $i < $countList; $i++) {
                $appointment = $appointmentsBeforeList[$i];
                $agenda['appointmentsBefore'][] = $this->toArray($appointment);

                if ($appointment->end_date <= $startDate->getTimestamp()) {
                    $agenda['appointmentsAvailable'][] = [$appointment->end_date, $startDate->getTimestamp()];
                }

                if (($i + 1) <= count($appointmentsBeforeList)) {
                    break;
                }

                if ($appointmentsBeforeList[$i + 1]->start_date - $appointment->end_date >= 0) {
                    $agenda['appointmentsAvailable'][] = [
                        $appointment->end_date, $appointmentsBeforeList[$i + 1]->start_date
                    ];
                }
            }
        }

        $appointmentsAfterList = $appointmentsAfter->get();
        $countAfterList = count($appointmentsAfterList);
        if ($countAfterList > 0) {
            if ($startDate->getTimestamp() <= $appointmentsAfterList[0]->start_date) {
                $agenda['appointmentsAvailable'][] = [
                    $startDate->getTimestamp(), $appointmentsAfterList[0]->start_date
                ];
            }

            for ($i = 0; $i < $countAfterList; $i++) {
                $appointment = $appointmentsAfterList[$i];
                $agenda['appointmentsAfter'][] = $this->toArray($appointment);

                if ($appointment->end_date <= $afterStartDate) {
                    $agenda['appointmentsAvailable'][] = [$appointment->end_date, $afterStartDate];
                }

                if (($i + 1) <= count($appointmentsAfterList)) {
                    break;
                }

                if ($appointmentsAfterList[$i + 1]->start_date - $appointment->end_date > 0) {
                    $agenda['appointmentsAvailable'][] = [
                        $appointment->end_date, $appointmentsAfterList[$i + 1]->start_date
                    ];
                }
            }
        }

        return ResponseBuilder::success($agenda);
    }

    /**
     *
     * * @OA\Schema(
     *     schema="DeleteAppointmentRequest",
     *     type="object",
     *     title="Delete Appointment Request",
     *     required={"reason_for_delete"},
     *     properties={
     *         @OA\Property(property="reason_for_delete", type="string", enum={"error","patient","doctor"})
     *     },
     * )
     * @OA\Delete(
     *   path="/api/tenant/appointments/{id}",
     *   summary="Delete Appointment",
     *   tags={"Agenda"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointment id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="Delete Appointment object",
     *         @OA\JsonContent(ref="#/components/schemas/DeleteAppointmentRequest")
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function destroy($id, Request $request)
    {
        $rules = [
            'reason_for_delete' => 'required|in:error,patient,doctor',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $appointment = Appointment::find($id);
        if ($appointment) {

            $appointment_online = OnlineAppointment::where('appointment_id', $id)->first();
            if ($appointment_online) {
                $appointment_online->status = 'canceled';
                $appointment_online->reason_for_delete = $request->get('reason_for_delete');
                $appointment_online->save();

                $central_appointment = CentralAppointment::find($appointment_online->central_appointment_id);
                if ($central_appointment) {
                    $central_appointment->status = 'canceled';
                    $central_appointment->reason_for_delete = $request->get('reason_for_delete');
                    $central_appointment->save();
                }
                if (!$this->sendMailBookOnlineAppointment($appointment_online)) {
                    return ResponseBuilder::asSuccess(200)->withData($appointment->toArray())->withMessage('mail_not_sent')->build();
                }
            }

            $appointment->reason_for_delete = $request->get('reason_for_delete');
            $appointment->status = "canceled";
            $appointment->save();

            $tenant_id = tenant('id');
            if ($tenant_id) {
                $central_doctor = CentralDoctor::where([
                    ['tenant_doctor_id', $appointment->doctor_id],
                    ['tenant_id', $tenant_id]
                ])->first();

                if ($central_doctor) {
                    $global_appointment = GlobalAppointment::where('central_doctor_id', $central_doctor->id)
                        ->where('tenant_appointment_id', $appointment->id)
                        ->where('start_date', $appointment->start_date)
                        ->where('end_date', $appointment->end_date)
                        ->first();

                    if ($global_appointment) {
                        $global_appointment->delete();
                    }
                }
            }
            return ResponseBuilder::success();
        } else {
            return ResponseBuilder::asError(422)->withMessage('Appointment not found')->build();
        }
    }

    /**
     *
     * *
     *
     * @OA\Get(
     *   path="/api/tenant/appointments/{id}",
     *   summary="Get Appointment",
     *   tags={"Agenda"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointment id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function show($id, Request $request)
    {

        $appointment = Appointment::find($id);
        if ($appointment) {
            return ResponseBuilder::success($this->toArray($appointment));
        } else {
            return ResponseBuilder::asError(422)->withMessage('Appointment not found')->build();
        }
    }

    /**
     *
     * *
     *
     * @OA\Get(
     *   path="/api/tenant/appointments/nextmeeting/{id}",
     *   summary="Get next meeting",
     *   tags={"Agenda"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function GetNextMeeting($id, Request $request)
    {

        $date = new DateTime();
        $date = $date->getTimestamp();

        $appointment = Appointment::where([
            ['patient_id', $id],
            ['start_date', '>=', $date],
            ['status', 'planned']
        ])->orderBy('start_date', 'asc')->first();
        if ($appointment) {
            return ResponseBuilder::success($this->toArray($appointment));
        } else {
            return ResponseBuilder::asError(422)->withMessage('Appointment not found')->build();
        }
    }

    function days_in_month($month, $year)
    {
        // calculate number of days in a month
        return $month == 2 ? ($year % 4 ? 28 : ($year % 100 ? 29 : ($year % 400 ? 28 : 29))) : (($month - 1) % 7 % 2 ? 30 : 31);
    }

    /**
     * @param $appointmentType
     * @param  Appointment  $appointment
     * @param  Request  $request
     * @return array
     */
    public function extracted($appointmentType, Appointment $appointment, string $tenant_id, Request $request): array
    {
        if ($appointmentType->prepaid) {

            $roomId = $this->generateRoomId($appointment->id, $tenant_id, $request->patient_id);
            if ($appointmentType->isRemote) {
                $appointment->update(['teleconsultation' => $roomId, 'reference_payment' => $roomId]);
            } else {
                $appointment->update(['reference_payment' => $roomId]);
            }
            //$appointment->save();
            $this->sendMailBookOnlineAppointment($appointment);
        } elseif ($appointmentType->isRemote) {

            $roomId = $this->generateRoomId($appointment->id, $tenant_id, $request->patient_id);
            $appointment->update(['teleconsultation' => $roomId, 'reference_payment' => $roomId]);
            //$appointment->save();
            $this->sendMailTeleconsultation($appointment);
        }
        return array($tenant_id, $roomId);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/appointments/{id}/exists",
     *   summary="check if appointments exists for a patient",
     *   tags={"Agenda"},
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="patient ID"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param  int  $id
     * @param  Request  $request
     */
    public function checkPatientAppointements($id, Request $request)
    {
        $patient = Patient::find($id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        }

        $rules = [
            'start_date' => 'required|numeric',
            'end_date' => 'required|numeric',
            'doctor_id' => 'required',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $appointments = Appointment::where('patient_id', $patient->id)
            ->where('doctor_id', $request->doctor_id)
            ->whereIn('status', ["planned", "waiting_room", "in_consultation"])
            ->get();

        if ($appointments) {
            $start_date = Carbon::createFromTimestamp($request->start_date)->format('Y-m-d H:i');
            $end_date = Carbon::createFromTimestamp($request->end_date)->format('Y-m-d H:i');
            $flag = false;
            foreach ($appointments as $appointment) {
                $appointment_start_date = Carbon::createFromTimestamp($appointment->start_date)->format('Y-m-d H:i');
                $appointment_end_date = Carbon::createFromTimestamp($appointment->end_date)->format('Y-m-d H:i');
                if (($start_date >= $appointment_start_date && $start_date <= $appointment_end_date) || ($end_date <= $appointment_end_date && $end_date >= $appointment_start_date)) {
                    $flag = true;
                    break;
                }
            }
            if ($flag) {
                return ResponseBuilder::asSuccess(200)->withMessage('patient_has_appointments')->build();
            }
        }
        return ResponseBuilder::asSuccess(200)->withMessage('patient_has_no_appointments')->build();
    }
}
