<?php

namespace App\Api\Tenant\BETA\Controllers;

use Carbon\Carbon;
use App\Appointment;
use App\AppointmentType;
use App\Bill;
use App\Consultation;
use App\Http\Controllers\Controller;
use App\Models\Central\City;
use App\Patient;
use App\Prescription;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

/**
 * Class ConsultationController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Consultations",
 *     description="API Endpoints of ConsultationController"
 * )
 */
class ConsultationController extends Controller
{


    /**
     * Display a listing of the resource.
     *
     */
    public function __construct()
    {
        $this->middleware('permission:consultation-list|consultation-create|consultation-edit|consultation-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:consultation-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:consultation-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:consultation-delete', ['only' => ['destroy']]);
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/beta/consultations/{id}",
     *   summary="History Consultations",
     *   tags={"Type", "Consultations"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
   public function index($id, Request $request)
{
    $offset = $request->query('offset', 10);
    $page = $request->query('page', 1);
    $order_by = $request->query('order_by', 'created_at');
    $order = $request->query('order', 'desc');

    $patient = Patient::with('pregnancies')->find($id);
    if (!$patient) {
        return ResponseBuilder::asError(404)
            ->withMessage('patient_not_found')
            ->build();
    }

    $consultations = Consultation::with([
        'prescriptions',
        'doctor',
        'appointment.type',
        'patient' => function ($query) {
            $query->withTrashed();
        },
        'controles.doctor',
        'controles.patient',
        'controles.prescriptions',
    ])
        ->where('patient_id', $patient->id)
        ->whereIn('status', ['canceled', 'finished', 'pending'])
        ->orderBy('updated_at', 'desc');

    if ($request->filled('keyword')) {
        $consultations = $consultations->join(
                'consultation_prescriptions',
                'consultations.id',
                '=',
                'consultation_prescriptions.consultation_id'
            )
            ->select('consultations.*')
            ->whereRaw(DB::raw("
                CONCAT(
                    consultations.diagnostic, ' ',
                    consultation_prescriptions.name, ' ',
                    consultation_prescriptions.prescription_items
                ) ILIKE ?
            "), ["%{$request->keyword}%"]);
    } else {
        $consultations = $consultations->where('isControl', false);
    }

    
    if ($request->filled('start_date')) {
    $start = Carbon::createFromTimestamp((int) $request->query('start_date'));
    $consultations->whereDate('consultations.created_at', '>=', $start);

    }

    if ($request->filled('end_date')) {
    $end = Carbon::createFromTimestamp((int) $request->query('end_date'));
    $consultations->whereDate('consultations.created_at', '<=', $end);

    }

    $list_consultations = $consultations
        ->orderBy($order_by, $order)
        ->paginate($offset, ['*'], 'page', $page);

    foreach ($list_consultations as $key => $consultation) {
        $list_consultations[$key] = $this->toArrayV2($consultation);
    }

    $data = array_merge(
        $list_consultations->toArray(),
        ['order_by' => $order_by, 'order' => $order]
    );

    return ResponseBuilder::asSuccess(200)->withData($data)->build();
}


    public function toArrayV2(Consultation $consultation)
    {
        $createdAt = new \DateTime($consultation->created_at);
        $pregnancy_data = $this->getPregnancyData($consultation->patient);
        $city = $consultation->patient->city_residence
            ? City::find($consultation->patient->city_residence)
            : null;
        return [
            'id' => $consultation->id,
            'doctor_id' => $consultation->doctor_id,
            'doctor' => $this->getFullName($consultation->doctor),
            'appointment_id' => $consultation->appointment_id,
            'patient_id' => $consultation->patient_id,
            'patient' => $this->getFullName($consultation->patient),
            'appointment_type' => $consultation->appointment->type->name,
            'data' => $consultation->data,
            'documents' => $consultation->documents ?? [],
            'diagnostic' => $consultation->diagnostic,
            'status' => $consultation->status,
            'isInvoiced' => $consultation->isInvoiced,
            'isControl' => $consultation->isControl,
            'isRemote' => $consultation->isRemote(),
            'isAtHome' => $consultation->isAtHome(),
            'allowances' => $consultation->allowances->toArray(),
            'controles' => $this->formatControles($consultation->controles),
            'parent_id' => $consultation->parent_id,
            'current_step' => $consultation->current_step,
            'hasPrescription' => $consultation->hasPrescription(),
            'consultation_prescription' => $consultation->consultation_prescriptions ?? null,
            'prescription' => $this->prescriptionToArray($consultation->prescriptions()->first()),
            'created_at' => $createdAt->getTimestamp(),
            'patient_data' => $this->getPatientData($consultation->patient, $city),
            'pregnancies' => $pregnancy_data,
        ];
    }

    private function getPregnancyData($patient)
    {
        if ($patient->civility !== 'female' || !$patient->pregnancies) return null;
        $latest_pregnancy = $patient->pregnancies()->where('archive', false)->latest()->first();
        return $latest_pregnancy ? [
            'ddr' => $latest_pregnancy->ddr,
            'ddg' => $latest_pregnancy->ddg,
            'children_nbr' => $latest_pregnancy->children_nbr,
        ] : null;
    }

    private function getFullName($user)
    {
        return $user->first_name . ' ' . $user->last_name;
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Consultation $consultation)
    {
        $createdAt = new \DateTime($consultation->created_at);
        $dataControles = [];
        if ($consultation->status === 'finished') {
            $controles = Consultation::where([
                ['parent_id', $consultation->id],
                ['isControl', true],
            ])->get();
            if ($controles) {
                foreach ($controles as $controle) {
                    $dataControles[] = [
                        'id' => $controle->id,
                        'doctor_id' => $controle->doctor_id,
                        'doctor' => $controle->doctor->first_name . ' ' . $controle->doctor->last_name,
                        'appointment_id' => $controle->appointment_id,
                        'patient_id' => $controle->patient_id,
                        'parent_id' => $controle->parent_id,
                        'patient' => $controle->patient->first_name . ' ' . $controle->patient->last_name,
                        'patient_mobile' => $controle->patient->mobile ?? null,
                        'patient_city' => $controle->patient->city ?? null,
                        'patient_age' => $controle->patient->birth_date ?? null,
                        'data' => $controle->data,
                        'status' => $controle->status,
                        'isInvoiced' => $controle->isInvoiced,
                        'isControl' => $controle->isControl,
                        'isRemote' => $controle->isRemote(),
                        'isAtHome' => $controle->isAtHome(),
                        'alowances' => ($controle->allowances) ? $controle->allowances->toArray() : null,
                        'current_step' => $controle->current_step,
                        'hasPrescription' => $controle->hasPrescription(),
                        'control_prescription' => $controle->consultation_prescriptions ?? null,
                        'prescription' => $this->prescriptionToArray(
                            $controle->prescriptions()->first()
                        ),
                        'diagnostic' => $controle->diagnostic,
                        'documents' => $controle->documents ?? [],
                        'created_at' => (new \DateTime($controle->created_at))->getTimestamp(),
                        'updated_at' => (new \DateTime($controle->updated_at))->getTimestamp(),
                    ];
                }
            }
        }
        $city = !is_null($consultation->patient->city_residence) ? City::find($consultation->patient->city_residence) : null;

        if ($consultation->patient && $consultation->patient->civility === 'female' && $consultation->patient->pregnancies) {
            $latest_pregnancy = $consultation->patient->pregnancies()->where('archive', false)->latest()->first();

            if ($latest_pregnancy) {
                $pregnancy_data = [
                    'ddr' => $latest_pregnancy->ddr ?? null,
                    'ddg' => $latest_pregnancy->ddg ?? null,
                    'children_nbr' => $latest_pregnancy->children_nbr ?? null,
                ];
            }
        }

        return [
            'id' => $consultation->id,
            'doctor_id' => $consultation->doctor_id,
            'doctor' => $consultation->doctor->first_name . ' ' . $consultation->doctor->last_name,
            'appointment_id' => $consultation->appointment_id,
            'patient_id' => $consultation->patient_id,
            'patient' => $consultation->patient->first_name . ' ' . $consultation->patient->last_name,
            'appointment_type' => $consultation->appointment->type->name,
            'data' => $consultation->data,
            'documents' => $consultation->documents ?? [],
            'diagnostic' => $consultation->diagnostic,
            'status' => $consultation->status,
            'isInvoiced' => $consultation->isInvoiced,
            'isControl' => $consultation->isControl,
            'isRemote' => $consultation->isRemote(),
            'isAtHome' => $consultation->isAtHome(),
            'alowances' => ($consultation->allowances) ? $consultation->allowances->toArray() : null,
            'controles' => $dataControles,
            'parent_id' => $consultation->parent_id,
            'current_step' => $consultation->current_step,
            'hasPrescription' => $consultation->hasPrescription(),
            'consultation_prescription' => $consultation->consultation_prescriptions ?? null,
            'prescription' => $this->prescriptionToArray(
                $consultation->prescriptions()->first()
            ),
            'created_at' => $createdAt->getTimestamp(),
            'patient_data' => [
                'patient_id' => $consultation->patient_id,
                'patient' => $consultation->patient->first_name . ' ' . $consultation->patient->last_name,
                'patient_mobile' => $consultation->patient->mobile ?? null,
                'patient_city' => $city ? $city->name : null,
                'patient_birthday' => $consultation->patient->birth_date ?? null,
            ],
            'pregnancies' => $pregnancy_data ?? null,
        ];
    }

    public function prescriptionToArray($prescription)
    {
        if (!$prescription) {
            return null;
        }

        $result = [
            'consultation_id' => $prescription->consultation_id,
            'therapy_indications' => $prescription->therapy_indications,
            'exams' => $prescription->exams ?: [],
            'medicines' => $prescription->medicines ?: [],
            'biologies' => $prescription->biologies ?: [],
            'anapaths' => $prescription->anapaths ?: [],
            'endoscopies' => $prescription->endoscopies ?: [],
            'other_exams' => $prescription->other_exams ?: [],
            'exams_html' => $prescription->exams_html ?: '',
            'medicines_html' => $prescription->medicines_html ?: '',
            'biologies_html' => $prescription->biologies_html ?: '',
            'anapaths_html' => $prescription->anapaths_html ?: '',
            'endoscopies_html' => $prescription->endoscopies_html ?: '',
            'other_exams_html' => $prescription->other_exams_html ?: ''
        ];

        return $result;
    }

    private function formatControles($controles)
    {
        return $controles->map(function ($controle) {

            return
                [
                    'id' => $controle->id,
                    'doctor_id' => $controle->doctor_id,
                    'doctor' => $this->getFullName($controle->doctor),
                    'appointment_id' => $controle->appointment_id,
                    'patient_id' => $controle->patient_id,
                    'parent_id' => $controle->parent_id,
                    'patient' => $controle->patient->first_name . ' ' . $controle->patient->last_name,
                    'patient_mobile' => $controle->patient->mobile ?? null,
                    'patient_city' => $controle->patient->city ?? null,
                    'patient_age' => $controle->patient->birth_date ?? null,
                    'data' => $controle->data,
                    'status' => $controle->status,
                    'isInvoiced' => $controle->isInvoiced,
                    'isControl' => $controle->isControl,
                    'isRemote' => $controle->isRemote(),
                    'isAtHome' => $controle->isAtHome(),
                    'alowances' => ($controle->allowances) ? $controle->allowances->toArray() : null,
                    'current_step' => $controle->current_step,
                    'hasPrescription' => $controle->hasPrescription(),
                    'control_prescription' => $controle->consultation_prescriptions ?? null,
                    'prescription' => $this->prescriptionToArray($controle->prescriptions()->first()),

                    'diagnostic' => $controle->diagnostic,
                    'documents' => $controle->documents ?? [],
                    'created_at' => (new \DateTime($controle->created_at))->getTimestamp(),
                    'updated_at' => (new \DateTime($controle->updated_at))->getTimestamp(),
                ];
        })->toArray();
    }

    private function getPatientData($patient, $city)
    {
        return [
            'patient_id' => $patient->id,
            'patient' => $this->getFullName($patient),
            'patient_mobile' => $patient->mobile ?? null,
            'patient_city' => $city->name ?? null,
            'patient_birthday' => $patient->birth_date ?? null,
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/consultationsV2/list/{id}",
     *   summary="History Consultations with pagination",
     *   tags={"Type", "Consultations V2"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function consultationList($patient_id, Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $consultations = Consultation::with(['appointment.type', 'prescriptions'])
            ->where('patient_id', $patient_id)
            ->whereIn('status', ['canceled', 'finished', 'pending'])
            ->orderBy($order_by, $order);

        if ($request->has('keyword') && $request->filled('keyword')) {
            $consultations = $consultations->join('consultation_prescriptions', 'consultations.id', '=', 'consultation_prescriptions.consultation_id')
                ->select('consultations.*')
                ->whereRaw(DB::raw("CONCAT(consultations.diagnostic, ' ', consultation_prescriptions.name, ' ', consultation_prescriptions.prescription_items) ILIKE ?"), ["%{$request->keyword}%"]);
        } else {
            $consultations = $consultations->where('isControl', false);
        }
        $list_consultations = $consultations->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);
        foreach ($list_consultations as $key => $consultation) {
            $list_consultations[$key] = [
                'id' => $consultation->id,
                'appointment_type' => $consultation->appointment && $consultation->appointment->type ? $consultation->appointment->type->name : null,
                'created_at' => $consultation->created_at->timestamp,
            ];
        }
        $data = array_merge($list_consultations->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/consultationsV2/details/{id}",
     *   summary="Consultation details",
     *   tags={"Type", "Consultations V2"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function consultationDetails($consultationId)
    {
        $consultation = Consultation::with([
            'prescriptions',
            'doctor',
            'appointment.type',
            'patient' => function ($query) {
                $query->withTrashed();
            },
            'controles.doctor',
            'controles.patient',
            'controles.prescriptions',
        ])->find($consultationId);
        if (!$consultation) {
            return ResponseBuilder::asError(404)
                ->withMessage('consultation_not_found')
                ->build();
        }
        $data = $this->toArrayV2($consultation);
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/beta/tenant/consultations",
     *   summary="Add consultation",
     *   tags={"Consultations"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Consultation object",
     *         @OA\JsonContent(ref="#/components/schemas/ConsultationRequest")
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
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }
        $rules = [
            'patient_id' => 'required',
            'data' => 'required',
            'appointment_id' => 'required',
            'status' => 'in:pending,canceled,finished',
            'parent_id' => 'numeric',

        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $consultation = Consultation::firstWhere([
            'patient_id' => $request->patient_id,
            'appointment_id' => $request->appointment_id,
            'doctor_id' => $request->doctor_id,
        ]);

        if (!$consultation) {
            $consultation = new Consultation($request->all());
            $consultation->doctor_id = $user->id;

            if ($consultation->save()) {
                if ($request->has('allowances')) {
                    $consultation->allowances()->attach($request->allowances);
                }

                $consultation = Consultation::find($consultation->id);
            } else {
                return ResponseBuilder::error(500);
            }

        } else {

            $consultation->allowances()->detach();
            $consultation->update($request->all());

            if ($consultation->save()) {

                if ($request->has('allowances')) {
                    $consultation->allowances()->attach($request->allowances);
                }

                if ($consultation->status === 'finished') {
                    $consultation->appointment->update(['status' => 'finished']);
                    tenantCacheFlush(['patients_index', 'patients_show']);
                    $this->createDraftBill($consultation);
                }


            } else {
                return ResponseBuilder::error(500);
            }
        }

        $appointment = Appointment::firstWhere('id', $request->appointment_id);
        if ($appointment) {
            $appointment->status = 'in_consultation';
            $appointment->save();
        }

        $bill = Bill::firstWhere('appointment_id', $consultation->appointment->id);
        if ($bill) {
            $bill->consultation_id = $consultation->id;
            $bill->save();
        }

        return ResponseBuilder::success($this->toArray($consultation));
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/beta/consultation/{id}",
     *   summary="update consultation",
     *   tags={"Consultations"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Consultation object",
     *         @OA\JsonContent(ref="#/components/schemas/ConsultationRequest")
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
     */
    public function update($id, Request $request)
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }
        $rules = [
            'status' => 'in:pending,canceled,finished',

        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $consultation = Consultation::find($id);
        if (!$consultation) {
            return ResponseBuilder::asError(404)->withMessage('consultation not found.');
        }

        $consultation->allowances()->detach();
        $consultation->update($request->all());

        if ($consultation->save()) {

            $appointment = Appointment::firstWhere('id', $consultation->appointment_id);
            if ($appointment) {
                $appointment->status = 'in_consultation';
                $appointment->save();
            }

            if ($request->has('allowances')) {
                $consultation->allowances()->attach($request->allowances);
            }
            if ($consultation->status === 'finished') {
                $consultation->appointment->update(['status' => 'finished']);
                $this->createDraftBill($consultation);
            }
            return ResponseBuilder::success($this->toArray($consultation));
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     * create bill on draft mode
     * @param Consultation $consultation
     */
    public function createDraftBill(Consultation $consultation): void
    {
        $bill = Bill::firstWhere('consultation_id', $consultation->id);

        if (!$bill && $consultation->status === 'finished') {
            $bill = new Bill();
            $bill->appointment_id = $consultation->appointment_id;
            $bill->consultation_id = $consultation->id;

            if ($bill->save()) {
                $appointementPrice = $consultation->appointment->type->price ?: 0;
                $total = $appointementPrice;

                $bill->billDetails()->create([
                    'category' => 'appointment_type',
                    'product_id' => $consultation->appointment->type->id,
                    'bill_id' => $bill->id,
                    'price' => $appointementPrice,
                ]);

                foreach ($consultation->allowances as $allowance) {
                    $allowancePrice = $allowance->price ? $allowance->price : 0;
                    $bill->billDetails()->create([
                        'category' => 'allowance',
                        'product_id' => $allowance->id,
                        'price' => $allowancePrice,
                    ]);

                    $total = $total + $allowancePrice;
                }

                $bill->total = $total;
                $bill->draft_mode = 1;
                $bill->discount = 0;
                $bill->reference = 'saved_in_draft_mode';
                $bill->save();
            }
        }

    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/beta/consultations/withoutappointment",
     *   summary="Add consultation without appointment",
     *   tags={"Consultations"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Consultation object",
     *         @OA\JsonContent(ref="#/components/schemas/ConsultationRequest")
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
    public function storeWithoutAppointment(Request $request)
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }
        $rules = [
            'patient_id' => 'required',
            'data' => 'required',
            'status' => 'in:pending,canceled,finished',
            'parent_id' => 'numeric',
            'appointment_type_id' => 'numeric',

        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $date = new \DateTime();
        $star_date = $date->getTimestamp();
        $end_date = $star_date + 1800;

        $isControle = false;
        if ($request->has('appointment_type_id')) {
            $appointment_type = AppointmentType::firstWhere('id', $request->appointment_type_id);
        } else {
            if ($request->has('parent_id')) {
                $isControle = true;
            }
            $appointment_type = AppointmentType::firstWhere([
                'isActive' => true,
                'doctor_id' => $user->id,
                'isDefault' => true,
                'isControle' => $isControle,
                'isRemote' => false,
            ]);
            if (!$appointment_type) {
                return ResponseBuilder::asError(404)->withMessage('appointment_type_not_found')->build();
            }
        }

        $appointment = Appointment::create([
            "doctor_id" => $user->id,
            "type_id" => $appointment_type->id,
            "patient_id" => $request->patient_id,
            "start_date" => $star_date,
            "end_date" => $end_date,
            "status" => "in_consultation"
        ]);
        $consultation = new Consultation($request->all());
        $consultation->doctor_id = $user->id;
        $consultation->appointment_id = $appointment->id;

        if ($consultation->save()) {
            if ($request->has('allowances')) {
                $consultation->allowances()->attach($request->allowances);
            }

            $consultation = Consultation::find($consultation->id);
            $bill = Bill::firstWhere('appointment_id', $consultation->appointment->id);
            if ($bill) {
                $bill->consultation_id = $consultation->id;
                $bill->save();
            }
            return ResponseBuilder::success($this->toArray($consultation));
        }

        return ResponseBuilder::error(500);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/beta/consultation/step/{id}",
     *   summary="get current step consultation",
     *   tags={"Consultations"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     * @param Request $request
     */
    public function getCurrentStep($id)
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }


        $consultation = Consultation::find($id);

        if ($consultation) {
            $data['current_step'] = $consultation->current_step;
            return ResponseBuilder::success($data);
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     ** @OA\Schema(
     *     schema="SetStepConsultationRequestBETA",
     *     type="object",
     *     title="sey step in Consultation Request",
     *     required={"current_step"},
     *     properties={
     *         @OA\Property(property="current_step", type="current_step"),
     *     }
     * )
     * @OA\Patch (
     *   path="/api/tenant/beta/consultation/step/{id}",
     *   summary="get current step consultation",
     *   tags={"Consultations"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="set step in Consultation object",
     *         @OA\JsonContent(ref="#/components/schemas/SetStepConsultationRequestBETA")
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
     */
    public function setCurrentStep($id, Request $request)
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }
        $rules = [
            'current_step' => 'required|integer|between:1,6',

        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $consultation = Consultation::find($id);

        if ($consultation) {
            $consultation->current_step = $request->current_step;
            $consultation->save();
            $data['current_step'] = $consultation->current_step;
            return ResponseBuilder::success($data);
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/beta/consultation/show/{id}",
     *   summary="show consultation",
     *   tags={"Consultations"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     * @param Request $request
     */
    public function show($id)
    {
        // $user = Auth::user();
        // if (!$user->isDoctor) {
        //     return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        // }

        $consultation = Consultation::with(['patient.pregnancies'])->find($id);

        if ($consultation) {
            return ResponseBuilder::success($this->toArray($consultation));
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/beta/consultation/existing/{id}",
     *   summary="check existing pending consultations",
     *   tags={"Consultations"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     * @param Request $request
     */
    public function getExistingPendingConsultation($id)
    {
        $patient = Patient::find($id);
        if ($patient) {
            $consultation = Consultation::with(['patient.pregnancies'])
                ->where([
                    ['patient_id', $id],
                    ['status', 'pending']
                ])->orderBy('created_at', 'desc')->first();
            $data = [];
            if ($consultation) {
                $data['pending_consultation_exist'] = true;
                $data['consultation_id'] = $consultation->id;
                $data['consultation'] = $this->toArray($consultation);
                return ResponseBuilder::success($data);
            } else {
                $data['pending_consultation_exist'] = false;
                $data['consultation_id'] = null;
                $data['consultation'] = null;
                return ResponseBuilder::success($data);
            }
        }
        return ResponseBuilder::error(500);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/beta/consultations/{id}/prescription",
     *   summary="show prescription of the given consultation",
     *   tags={"Consultations"},
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     * @param Request $request
     */
    public function getPrescription($id)
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $consultation = Consultation::find($id);

        if ($consultation) {
            $prescription = Prescription::firstWhere('consultation_id', $id);

            if ($prescription) {
                return ResponseBuilder::success($this->prescriptionToArray($prescription));
            } else {
                return ResponseBuilder::asError(404)->withMessage('prescription not found')->build();
            }
        } else {
            return ResponseBuilder::asError(404)->withMessage('consultation not found')->build();
        }
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/beta/consultations/noBills/{patientId}",
     *   summary="Get patient's Consultations with no bills",
     *   tags={"Consultations"},
     *  @OA\Parameter(
     *         name="patientId",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $patientId
     * @param Request $request
     */
    public function getConsultationsWithNoBills($patientId)
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        // $consultation = Consultation::rightJoin('bills','bills.consultation_id','consultations.id')->
        //                         where('consultations.patient_id',$patientId)->where('consultations.status','finished')->get('consultations.*');
        $consultations = Consultation::where('patient_id', $patientId)->where('status', 'finished')
            /*->whereNotIn('id', function ($query) {
                $query->select('consultation_id')
                    ->from('bills');
            })*/
            ->whereIn('id', function ($query) {
                $query->select('consultation_id')
                    ->from('bills')->where('reference', 'saved_in_draft_mode')->whereNull('deleted_at');
            })->get();

        if (!$consultations)
            return ResponseBuilder::asError(404)->withMessage('consultation not found')->build();

        $data = [];
        foreach ($consultations as $consultation) {
            $data[] = $this->fullToArray($consultation);
        }

        return ResponseBuilder::success($data);
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function fullToArray(Consultation $consultation)
    {
        $createdAt = new \DateTime($consultation->created_at);
        $total = 0;
        $discount = 0;
        $allowances = [];
        $total += $consultation->appointment->type->price ? $consultation->appointment->type->price : 0;
        foreach ($consultation->allowances as $allowance) {
            $allowancePrice = $allowance->price ? $allowance->price : 0;
            $total = $total + $allowancePrice;
            $allowances[] = [
                'id' => $allowance->id,
                'name' => $allowance->name,
                'price' => $allowance->price,
            ];
        }

        return [
            'id' => $consultation->id,
            'doctor_id' => $consultation->doctor_id,
            'doctor' => $consultation->doctor->first_name . ' ' . $consultation->doctor->last_name,
            'patient_id' => $consultation->patient_id,
            'patient' => $consultation->patient->first_name . ' ' . $consultation->patient->last_name,
            'appointment_id' => $consultation->appointment_id,
            'status' => $consultation->status,
            'isInvoiced' => $consultation->isInvoiced,
            'isControl' => $consultation->isControl,
            'isRemote' => $consultation->isRemote(),
            'isAtHome' => $consultation->isAtHome(),
            'allowances' => $allowances,
            'total' => $total,
            'discount' => $discount,
            'parent_id' => $consultation->parent_id,
            'created_at' => $createdAt->getTimestamp()
        ];
    }

}
