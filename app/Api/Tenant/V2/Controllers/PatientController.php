<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Allergie;
use App\Antecedent;
use App\Appointment;
use App\AppointmentType;
use App\Bill;
use App\Consultation;
use App\ConsultationDocument;
use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\City;
use App\Models\Central\Country;
use App\Models\Central\Organisation;
use App\Patient;
use App\PatientContact;
use App\PatientDocument;
use App\RiskFactor;
use App\Services\ConsultationDocument\Destroy as DestroyConsultationDocument;
use App\Services\PatientDocument\Destroy as DestroyDocument;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;


// use Illuminate\Http\Response;

class PatientController extends Controller
{

    /**
     * Controller constructor.
     */
    function __construct()
    {
        $this->middleware('permission:patient-list', ['only' => ['show', 'index', 'archived', 'patientBills']]);
        $this->middleware('permission:patient-create', ['only' => ['store']]);
        $this->middleware('permission:patient-edit', ['only' => ['update', 'archive', 'unarchive']]);
        $this->middleware('permission:patient-delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of patients.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $isArchived = $request->get('isArchived', false);
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $patients = Patient::with(['pregnancies', 'ddrs'])->where('archived', $isArchived);

        if ($request->has('keyword')) {
            $patients = $patients->where(
                DB::raw("CONCAT(first_name, ' ', last_name, ' ', mobile)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $listPatients = $patients->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);
        foreach ($listPatients as $key => $patient) {
            $listPatients[$key] = $this->toArray($patient);
        }
        $data = array_merge($listPatients->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Patient $patient)
    {
        if ($patient->civility === 'female') {
            $latest_ddrs = $patient->ddrs()->latest()->first();
            $latest_pregnancy = $patient->pregnancies()->where('archive', false)->latest()->first();

            $ddr = null;
            if ($latest_ddrs || $latest_pregnancy) {
                $ddr = collect([$latest_ddrs->ddr ?? null, $latest_pregnancy->ddr ?? null])
                    ->filter()
                    ->max();
            }

            if ($latest_pregnancy) {
                $is_pregnant = true;
                $pregnancy_data = [
                    'ddr' => $latest_pregnancy->ddr ?? null,
                    'ddg' => $latest_pregnancy->ddg ?? null,
                    'children_nbr' => $latest_pregnancy->children_nbr ?? null,
                ];
            }
        }
        $org = Organisation::find($patient->organization_id);
        $current_timestamp = Carbon::now()->timestamp;
        $last_visit = Appointment::where([
            ['patient_id', $patient->id],
            ['status', 'finished'],
            ['start_date', '<=', $current_timestamp],
        ])->orderBy('start_date', 'desc')->first();
        $next_visit = Appointment::where([
            ['patient_id', $patient->id],
            ['status', 'planned'],
            ['start_date', '>', $current_timestamp],
        ])->orderBy('start_date', 'asc')->first();
        $patient_response = [
            'id' => $patient->id,
            'first_name' => $patient->first_name,
            'last_name' => $patient->last_name,
            'civility' => $patient->civility,
            'cin' => $patient->cin,
            'birth_date' => $patient->birth_date,
            'birth_place' => $patient->birth_place,
            'mobile' => $patient->mobile,
            'email' => $patient->email,
            'adress' => $patient->address,
            'marital_status' => $patient->marital_status,
            'nationality' => $patient->nationality,
            'city' => $patient->city,
            'country' => $patient->country,
            'city_residence' => $patient->city_residence,
            'country_residence' => $patient->country_residence,
            'organization_id' => $patient->organization_id,
            'organization_name' => ($org) ? $org->name : null,
            'affiliation_type' => $patient->affiliation_type,
            'affiliation_number' => $patient->affiliation_number,
            'allergies' => $patient->allergies,
            'profession' => $patient->profession,
            'antecedents' => $patient->antecedents,
            'archived' => $patient->archived,
            'blood_type' => $patient->blood_type,
            'country_object' => !is_null($patient->country) && is_numeric($patient->country) ? Country::find($patient->country) : null,
            'city_object' => !is_null($patient->city) && is_numeric($patient->city) ? City::find($patient->city) : null,
            'country_residence_object' => !is_null($patient->country_residence) && is_numeric($patient->country_residence) ? Country::find($patient->country_residence) : null,
            'city_residence_object' => !is_null($patient->city_residence) && is_numeric($patient->city_residence) ? City::find($patient->city_residence) : null,
            'lastVisit' => ($last_visit) ? $last_visit->start_date : null,
            'nextVisit' => ($next_visit) ? $next_visit->start_date : null,
            'pregnancies' => $pregnancy_data ?? null,
            'ddr' => $ddr ?? null,
            'is_pregnant' => $is_pregnant ?? false,
        ];


        if ($patient->contact()->exists()) {
            $contact = $patient->contact;
            $contact_response = [
                'contact' => [
                    'id' => $contact->id,
                    'first_name' => $contact->first_name,
                    'last_name' => $contact->last_name,
                    'mobile' => $contact->mobile,
                    'email' => $contact->email,
                    'family_relations' => $contact->family_relations,
                ],
            ];
            $response = array_merge($patient_response, $contact_response);
        } else {
            $response = $patient_response;
        }

        return $response;
    }

    /**
     * filter for patients with specific fields.
     */
    public function filter(Request $request)
    {
        $isArchived = $request->get('isArchived', false);
        $first_name = strtolower($request->get('first_name', null));
        $last_name = strtolower($request->get('last_name', null));

        $patients = Patient::where('archived', $isArchived);

        if (!is_null($first_name) && !is_null($last_name)) {
            $patients = $patients->whereRaw('LOWER(first_name) = ?', [$first_name])
                ->whereRaw('LOWER(last_name) = ?', [$last_name]);
        }

        $patients = $patients->orderByDesc('updated_at')->paginate(5, ['*'], 'page');
        $data = $patients->toArray();

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Search for patients using first and last name concatenated.
     * NOTE: ILIKE, is case insencetive LIKE, and is only supported
     * in Postgres.
     * TODO: to be depricated.
     */
    public function search(Request $request)
    {
        $isArchived = $request->get('isArchived', false);
        $patients = Patient::where('archived', $isArchived)->where(
            DB::raw("CONCAT(first_name, ' ', last_name, ' ', mobile)"),
            'ILIKE',
            "%" . $request->name . "%"
        )->orderByDesc('updated_at')->paginate(10);
        $data = $patients->toArray();

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Display the specified patient.
     *
     * @param Patient $patient
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $patient = Patient::with(['pregnancies', 'ddrs'])->find($id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient not found')->build();
        }

        return ResponseBuilder::success($this->toArray($patient));
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/patients",
     *   summary="Add patient",
     *   tags={"Patients"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Patient object",
     *         @OA\JsonContent(ref="#/components/schemas/PatientRequest")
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
        $rules = [
            'first_name' => 'required',
            'last_name' => 'required',
            'civility' => 'required|in:male,female',
            'cin' => 'min:5',
            'address' => 'string',
            'profession' => 'string|nullable',
            'blood_type' => 'nullable|string|in:A+,A-,B+,B-,AB+,AB-,O+,O-'
        ];

        if ($request->has('birth_date')) {
            $rules['birth_date'] = 'nullable|date|date_format:Y-m-d';
        }

        if ($request->has('email') && $request->email) {
            $rules['email'] = 'email';
        }

        if ($request->has('adress') && $request->adress) {
            $request['address'] = $request->adress;
        }

        $v = Validator::make($request->except('contact'), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $patient = new Patient($request->except('contact'));

        if ($patient->save()) {
            $contact_from_request = $request->contact;
            if (!is_null($contact_from_request)) {
                PatientContact::create(array_merge(['patient_id' => $patient->id], $contact_from_request));
            }

            return ResponseBuilder::success($this->toArray($patient));
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/patients/{id}/bills",
     *   summary="unpaid bills of a specific patient",
     *   tags={"PATIENTS"},
     *   @OA\Parameter(
     *       name="reference",
     *       in="path",
     *       required=false,
     *       description="reference"
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     */
    public function patientBills($id, Request $request)
    {
        $isArchived = $request->get('isArchived', false);
        $page = $request->query('page', 1);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $user = Auth::user();

        $bills = Bill::join('consultations', 'consultations.id', 'bills.consultation_id')
            ->join('patients', 'patients.id', 'consultations.patient_id')
            ->join('appointments', 'appointments.id', 'consultations.appointment_id')
            ->join('appointment_types', 'appointment_types.id', 'appointments.type_id')
            ->where('patients.id', $id)->where('bills.isArchived', $isArchived);

        if ($request->has('reference') && $request->filled('reference')) {
            if ($request->reference === 'draft') {
                $bills = $bills->where('bills.draft_mode', 1);
            } else {
                $bills = $bills->where('bills.reference', 'ILIKE', "%" . $request->reference . "%")->where('bills.draft_mode', 0);
            }
        } else {
            $bills = $bills->where('bills.draft_mode', 0);
        }

        if ($user->isDoctor) {
            $bills->where('consultations.doctor_id', '=', Auth::id());
        } else {
            if ($user->parents) {
                $parents = [];
                foreach ($user->parents as $parent) {
                    $parents[] = $parent->id;
                }
                $bills->whereIn('consultations.doctor_id', $parents);

            }
        }

        $listBills = [];
        foreach ($bills->get("bills.*") as $bill) {
            $listBills[] = (new BillController())->toArray($bill);
        }

        $bills = $this->paginate($listBills, $offset, $page);
        $data = array_merge($bills->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Remove the specified patient from storage.
     *
     * @param Patient $patient
     * @return Response
     */
    public function destroy($id, Request $request)
    {
        $patient = Patient::find($id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient not found')->build();
        }
        $consultations = Consultation::where('patient_id', $patient->id)->get();
        $contact = $patient->contact;
        $documents = PatientDocument::where('patient_id', $id)->get();
        if ($patient->delete()) {
            if ($contact) {
                $contact->delete();
                tenantCacheFlush('patients_show:id:' . $id);
            }

            //remove all documents
            if ($documents) {
                foreach ($documents as $document) {
                    $document_destroyer = new DestroyDocument($document, $request);
                    $result = $document_destroyer->execute();
                }
            }

            if ($consultations) {
                foreach ($consultations as $consultation) {
                    $consultation_id = $consultation->id;
                    $consultation_documents = ConsultationDocument::where('consultation_id', $consultation_id)->get();
                    if ($consultation_documents) {
                        foreach ($consultation_documents as $document) {
                            $document_destroyer = new DestroyConsultationDocument($document, $request);
                            $result = $document_destroyer->execute();
                        }
                    }
                    //$consultation->delete();

                }
            }
            return ResponseBuilder::asSuccess(200)->withMessage('patient and contact deleted successfully')->build();
        }
    }

    /**
     * Archive a patient.
     *
     * @param Patient $patient
     * @return Response
     */
    public function archive($id)
    {
        $patient = Patient::find($id);
        if ($patient) {
            if ($patient->archived) {
                return ResponseBuilder::asSuccess(200)->withMessage('patient is already archived successfully')->build();
            } else {
                $patient->toggleArchive(true);
                return ResponseBuilder::asSuccess(200)->withMessage('patient has been archived successfully')->build();
            }
        } else {
            return ResponseBuilder::asError(404)->withMessage('patient not found')->build();
        }
    }

    /**
     * Unarchive a patient.
     *
     * @param Patient $patient
     * @return Response
     */
    public function unarchive($id)
    {
        $patient = Patient::find($id);
        if ($patient) {
            if ($patient->archived) {
                $patient->toggleArchive(false);
                return ResponseBuilder::asSuccess(200)->withMessage('patient has been unarchived successfully')->build();
            } else {
                return ResponseBuilder::asSuccess(200)->withMessage('patient is already unarchived successfully')->build();
            }
        } else {
            return ResponseBuilder::asError(404)->withMessage('patient not found')->build();
        }
    }


    /**
     * Get next appointment
     * @OA\Get(
     *   path="/api/tenant/patients/nextvisit/{id}",
     *   summary="Get next appointment",
     *   description="Get next appointment",
     *   tags={"Patients"},
     *     @OA\Parameter(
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
     * @return Response
     */
    public function getNextVisit($id)
    {
        $patient = Patient::find($id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient not found')->build();
        }
        $current_timestamp = Carbon::now()->timestamp;

        $appointment = Appointment::where([
            ['patient_id', $id],
            ['end_date', '>=', $current_timestamp]
        ])->whereIn("status", ["waiting_room", "planned"])->orderBy('end_date')->first();

        $agenda = null;
        if ($appointment) {
            return ResponseBuilder::success($this->appointmentToArray($appointment));
        }
        return ResponseBuilder::success($agenda);
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function appointmentToArray(Appointment $appointment)
    {

        return [
            'id' => $appointment->id,
            'doctor_id' => $appointment->doctor_id,
            'doctor' => $appointment->doctor->first_name . ' ' . $appointment->doctor->last_name,
            'patient_id' => $appointment->patient_id,
            'patient' => $appointment->patient->first_name . ' ' . $appointment->patient->last_name,
            'type_id' => $appointment->type_id,
            'type' => $appointment->type->name,
            'color' => $appointment->type->color,
            'isRemote' => $appointment->type->isRemote,
            'isAtHome' => $appointment->type->isAtHome,
            'isControle' => $appointment->type->isControle,
            'isPrepaid' => $appointment->type->prepaid,
            'start_date' => $appointment->start_date,
            'end_date' => $appointment->end_date,
            'arrived_at' => $appointment->arrived_at,
            'status' => $appointment->status,
            'comment' => $appointment->comment,
            'cancellation_reason' => $appointment->reason_for_delete,
            'consultation_id' => $this->getConsultation($appointment->id) ? $this->getConsultation($appointment->id)->id : null,
            'current_step' => $this->getConsultation($appointment->id) ? $this->getConsultation($appointment->id)->current_step : null,
        ];
    }

    public function getConsultation($appointment_id)
    {
        $consultation = Consultation::firstWhere('appointment_id', $appointment_id);
        return $consultation ?: null;
    }

    /**
     * Get contacts
     * @OA\Get(
     *   path="/api/tenant/patients/contact/{id}",
     *   summary="Get contacts",
     *   description="get contacts",
     *   tags={"Patients"},
     *     @OA\Parameter(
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
     * @return Response
     */
    public function getContact($id)
    {
        $patient = Patient::find($id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient not found')->build();
        }
        $contact_response = [];
        if ($patient->contact()->exists()) {
            $contact = $patient->contact;
            $contact_response = [
                'contact' => [
                    'id' => $contact->id,
                    'first_name' => $contact->first_name,
                    'last_name' => $contact->last_name,
                    'mobile' => $contact->mobile,
                    'email' => $contact->email,
                    'family_relations' => $contact->family_relations,
                ],
            ];
        }
        return ResponseBuilder::success($contact_response);
    }

    /**
     * Display a listing of the archived patients.
     * TODO: to be depricated.
     *
     * @return Response
     */
    public function archived(Request $request)
    {
        $isArchived = $request->get('isArchived', true);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $patients = Patient::where('archived', $isArchived);

        if ($request->has('keyword')) {
            $patients = $patients->where(
                DB::raw("CONCAT(first_name, ' ', last_name, ' ', mobile)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $patients = $patients->orderBy($order_by, $order)->paginate($offset);
        $data = array_merge($patients->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenent/patients/control",
     *   summary="Begin a control from patient",
     *   tags={"BACKOFFICE"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Consultation object",
     *         @OA\Parameter(name="patient_id",required=true),
     *         @OA\Parameter(name="data",required=true),
     *         @OA\Parameter(name="status",required=true),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return Response
     * @throws Exception
     */
    public function createControl($id, Request $request)
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('You are not a doctor!')->build();
        }
        $rules = [
            'data' => 'required',
            'status' => 'in:pending,canceled,finished',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $parent = Consultation::find($id);
        if (!$parent or $parent->isControl) return ResponseBuilder::asError(422)->withMessage('Consultation not found or is a control')->build();

        $date = new DateTime();
        $star_date = $date->getTimestamp();
        $end_date = $star_date + 1800;

        $appointment_type = AppointmentType::where('doctor_id', $user->id)->where('isDefault', 1)->first();
        $appointment = Appointment::create([
            "doctor_id" => $user->id,
            "type_id" => $appointment_type->id,
            "patient_id" => $parent->patient_id,
            "start_date" => $star_date,
            "end_date" => $end_date
        ]);
        $consultation = new Consultation($request->all());
        $consultation->doctor_id = $user->id;
        $consultation->appointment_id = $appointment->id;
        $consultation->patient_id = $parent->patient_id;
        $consultation->parent_id = $parent->id;
        $consultation->isControl = true;

        if ($consultation->save()) {
            return ResponseBuilder::success($consultation->toArray());
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenent/country/list",
     *   summary="Get a list of all countries without pagination",
     *
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function listCountries()
    {
        $countries = Country::all();

        return ResponseBuilder::success($countries);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/country/{id}/cities",
     *   summary="Get a list of all cities of a certain country",
     *   tags={"TENANT"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Country id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function listCities($id)
    {
        $country = Country::find($id);
        if (!$country) return ResponseBuilder::asError(404)->withMessage('Country not found')->build();

        $cities = $country->cities->map(function ($item, $key) {
            return $item->asArray();
        });

        return ResponseBuilder::success($cities);
    }

    public function listAllergies(Request $request, $id)
    {
        $patient = Patient::find($id);

        if (!$patient) return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();

        if ($request->has('keyword')) {
            $allergies = Allergie::where('allergie', 'ilike', '%' . $request->keyword . '%')
                ->get();
        } else {
            $allergies = $patient->allergies;
        }

        $data = [];
        $data['data'] = [];
        if ($allergies)
            foreach ($allergies as $allergie)
                $data['data'][] = $this->allergieToArray($allergie);
        $data = array_merge($data, ['total' => count($allergies)]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param Allergie $allergie
     * @return array
     */
    public function allergieToArray(Allergie $allergie)
    {
        return [
            'id' => $allergie->id,
            'name' => $allergie->allergie,
        ];
    }

    public function addAndAssignAllergie(Request $request, $id)
    {
        $patient = Patient::find($id);

        if (!$patient) return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();

        if (!is_null($request->allergie_id)) {
            $isAllergyAlreadyExist = DB::table('patients_allergies')->where([
                ["patient_id", $id],
                ["allergie_id", $request->allergie_id]
            ])->exists();

            if ($isAllergyAlreadyExist) {
                return ResponseBuilder::asError(400)->withMessage('allergie_already_assigned')->build();
            }
        } else if (is_null($request->allergie)) {
            return ResponseBuilder::asError(404)->withMessage('allergie_not_found')->build();
        }

        if ($request->has('allergie_id') && !is_null($request->allergie_id)) {
            $patient->allergies()->attach($request->allergie_id);
            return ResponseBuilder::asSuccess()->withMessage('allergie_assigned_successfully')->build();
        }
        if ($request->has('allergie') && !is_null($request->allergie)) {
            $data = array('allergie' => $request->allergie);
            $allergie = Allergie::create($data);
            $patient->allergies()->attach($allergie->id);
            return ResponseBuilder::asSuccess()->withData(['message' => 'allergie_assigned_successfully', "id" => $allergie->id])->build();
        }
    }

    public function deselectAllergie(Request $request, $id)
    {
        $patient = Patient::find($id);

        if (!$patient) return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        if ($request->has('allergie_id') && !is_null($request->allergie_id)) {
            $patient->allergies()->detach($request->allergie_id);
            return ResponseBuilder::asSuccess()->withMessage('allergie_deleted_successfully')->build();
        }
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenent/antecedents/patient/{id}",
     *   summary="add and assign antecedent",
     *   tags={"PATIENt"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Patient id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="antecedents object",
     *         @OA\Parameter(name="antecedents"),
     *         @OA\Parameter(name="type", description={"medical_background","surgical_history","family_history","obstetric_history"}),
     *         @OA\Parameter(name="comment"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function addAndAssignAntecedent(Request $request, $id)
    {
        $patient = Patient::find($id);

        if (!$patient) return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();

        if (!is_null($request->antecedent_id)) {
            $isAntecedentAlreadyAssigned = DB::table('patients_antecedents')->where([
                ["patient_id", $id],
                ["antecedent_id", $request->antecedent_id]
            ])->exists();

            if ($isAntecedentAlreadyAssigned) {
                return ResponseBuilder::asError(400)->withMessage('antecedent_already_assigned')->build();
            }
        } else if (is_null($request->name)) {
            return ResponseBuilder::asError(404)->withMessage('antecedent_not_found')->build();
        }


        if ($request->has('antecedent_id') && !is_null($request->antecedent_id)) {
            $patient->antecedents()->attach($request->antecedent_id);
            return ResponseBuilder::asSuccess()->withMessage('antecedent_assigned_successfully')->build();
        }
        if ($request->has('name') && !is_null($request->name)) {
            $data = [];
            $data['antecedent'] = $request->name;
            if ($request->has('type')) {
                $data['type'] = $request->type;
            }
            if ($request->has('comment')) {
                $data['comment'] = $request->comment;
            }
            $antecedent = Antecedent::create($data);
            $patient->antecedents()->attach($antecedent->id);
            return ResponseBuilder::asSuccess()->withData(["message" => 'antecedent_assigned_successfully', "id" => $antecedent->id])->build();
        }
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenent/antecedents/{id}",
     *   summary="update antecedent",
     *   tags={"PATIENt"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Antecedent id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="antecedents object",
     *         @OA\Parameter(name="name"),
     *         @OA\Parameter(name="type", description={"medical_background","surgical_history","family_history","obstetric_history"}),
     *         @OA\Parameter(name="comment"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function updateAntecedents($id, Request $request)
    {
        $rules = [
            'name' => 'string',
            'type' => 'string|in:medical_background,surgical_history,family_history,obstetric_history',
            'comment' => 'string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $antecedent = Antecedent::find($id);
        if (!$antecedent) {
            return ResponseBuilder::asError(404)->withMessage('antecedent not found')->build();
        }

        $inputs = $request->all();
        $inputs['antecedent'] = $inputs['name'];
        $antecedent->update($inputs);

        if ($antecedent->save()) {
            return ResponseBuilder::success($this->antecedentToArray($antecedent));
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     * Update the specified patient in storage.
     *
     * @param Request $request
     * @param Patient $patient
     * @return Response
     */
    public function update($id, Request $request)
    {
        $rules = [
            'first_name' => 'string',
            'last_name' => 'string',
            'civility' => 'string|in:male,female',
            'cin' => 'nullable|min:5',
            'address' => 'string',
            'profession' => 'string|nullable',
            'blood_type' => 'nullable|string|in:A+,A-,B+,B-,AB+,AB-,O+,O-'
        ];
        if ($request->has('birth_date')) {
            $rules['birth_date'] = 'nullable|date|date_format:Y-m-d';
        }

        if ($request->has('email') && $request->email) {
            $rules['email'] = 'email';
        }

        if ($request->has('adress') && $request->adress) {
            $request['address'] = $request->adress;
        }

        $v = Validator::make($request->except('contact'), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $patient = Patient::find($id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient not found')->build();
        }

        $patient->update($request->except('contact'));

        if ($patient->save()) {
            if ($request->has('contact')) {
                $contact = PatientContact::firstWhere('patient_id', $patient->id);

                if ($contact) {
                    $contact->update($request->contact);
                } else {
                    PatientContact::create(array_merge(['patient_id' => $patient->id], $request->contact));
                }
            }

            return ResponseBuilder::success($this->toArray($patient));
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     * Transform the resource into an array.
     *
     * @param Antecedent $antecedent
     * @return array
     */
    public function antecedentToArray(Antecedent $antecedent)
    {
        return [
            'id' => $antecedent->id,
            'name' => $antecedent->antecedent,
            'type' => $antecedent->type,
            'comment' => $antecedent->comment,
        ];
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenent/antecedents/patient/{id}",
     *   summary="detach antecedents",
     *   tags={"PATIENT"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Patient id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="antecedents object",
     *         @OA\Parameter(name="antecedent_id"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function deselectAntecedent(Request $request, $id)
    {
        $patient = Patient::find($id);

        if (!$patient) return ResponseBuilder::asError(404)->withMessage('Patient not found')->build();
        if ($request->has('antecedent_id') && !is_null($request->antecedent_id)) {
            $patient->antecedents()->detach($request->antecedent_id);
            return ResponseBuilder::asSuccess()->withMessage('antecedent_deleted_successfully')->build();
        }
    }

    /**
     * @OA\Get(
     *     path="/api/tenant/antecedents/patient/{id}",
     *     summary="Get List of antecedents",
     *     tags={"Patients"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Patient id"
     *     ),
     *     @OA\Response(response=200, description="successful operation"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     security={{"bearerAuth":{}}}
     * )
     *
     * @return Response
     */
    public function listAntecedents(Request $request, $id)
    {
        $patient = Patient::find($id);
        if (!$patient) return ResponseBuilder::asError(404)->withMessage('Patient not found')->build();

        if ($request->has('keyword')) {
            $antecedents = Antecedent::where('antecedent', 'ilike', '%' . $request->keyword . '%')
                ->get();
        } else {
            $antecedents = $patient->antecedents;
        }

        $data = [];
        $data['data'] = [];
        if ($antecedents)
            foreach ($antecedents as $antecedent)
                $data['data'][] = $this->antecedentToArray($antecedent);
        $data = array_merge($data, ['total' => count($antecedents)]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * @OA\Get(
     *     path="/api/tenant/patients/export",
     *     summary="Get patients file",
     *     tags={"Patients"},
     *     @OA\Response(response=200, description="successful operation"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     security={{"bearerAuth":{}}}
     * )
     *
     * @return Response
     */
    public function exportExcel(Request $request)
    {
        $isArchived = $request->get('isArchived', false);
        $patients = Patient::with(['organization', 'contact', 'allergies', 'antecedents', 'notes', 'doctorReferrals'])
            ->where('archived', $isArchived)->orderBy('updated_at', 'desc');

        if ($request->filled('keyword')) {
            $patients = $patients->where(
                DB::raw("CONCAT(first_name, ' ', last_name, ' ', mobile)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $listPatients = [];

        foreach ($patients->get() as $patient) {
            $allergies = [];
            $antecedents = [];
            $doctor_referrals = [];
            $notes = [];
            foreach ($patient->allergies as $allergy) {
                $allergies[] = $allergy->allergie ?? null;
            }
            foreach ($patient->antecedents as $antecedent) {
                $antecedents[] = $antecedent->antecedent ?? null;
            }
            foreach ($patient->notes as $note) {
                $notes[] = !is_null($note->note) ? strip_tags($note->note) : null;
            }
            foreach ($patient->doctorReferrals as $doctor_referral) {
                $doctor_referrals[] = optional($doctor_referral->doctorReferral)->first_name . ' ' . optional($doctor_referral->doctorReferral)->last_name ?? null;
            }
            $rData = [
                'id' => $patient->id,
                'first_name' => $patient->first_name,
                'last_name' => $patient->last_name,
                'civility' => $patient->civility,
                'cin' => $patient->cin,
                'birth_date' => $patient->birth_date,
                'birth_place' => $patient->birth_place,
                'mobile' => $patient->mobile,
                'email' => $patient->email,
                'marital_status' => $patient->marital_status,
                'nationality' => $patient->nationality,
                'country' => !is_null($patient->country_residence) && is_numeric($patient->country_residence) ? optional(Country::find($patient->country_residence))->name : null,
                'city' => !is_null($patient->city_residence) && is_numeric($patient->city_residence) ? optional(City::find($patient->city_residence))->name : null,
                'organization' => $patient->organization->name ?? null,
                'affiliation_type' => $patient->affiliation_type,
                'affiliation_number' => $patient->affiliation_number,
                'allergies' => json_encode($allergies),
                'antecedents' => json_encode($antecedents),
                'contact_email' => $patient->contact->email ?? null,
                'contact_mobile' => $patient->contact->mobile ?? null,
                'notes' => json_encode($notes),
                'doctor_referrals' => json_encode($doctor_referrals),
                'last_visit' => $patient->lastVisit ? Carbon::createFromTimestamp($patient->lastVisit)->format('d/m/y') : null,
            ];
            $listPatients[] = $rData;
        }

        $data = $listPatients;
        if (count($data) != 0) {
            $path = $this->excel_generator($data);
            return ResponseBuilder::success(['url' => $path]);
        }
        return ResponseBuilder::success(['url' => $data]);
    }

    public function excel_generator($data)
    {
        $styleArray1 = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ],
            'font' => [
                'bold' => true
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'argb' => 'D9D9D9'
                ]
            ]
        ];

        $data_length = count($data);
        $spreadsheet = new Spreadsheet();

        $spreadsheet->createSheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Patients');

        $this->header($sheet, $styleArray1);

        $length = $data_length + 1;
        $j = 0;
        for ($i = 2; $i <= $length; $i++) {
            $rData = $data[$j];
            $this->body($sheet, $i, $rData);
            $j++;
        }

        $writer = new Xlsx($spreadsheet);

        $tenant_id = tenant('id');
        $cabinet_name = Cabinet::firstWhere('tenant_id', $tenant_id)->name;
        $excel_name = 'patients-' . $cabinet_name . '.xlsx';
        $s3Directory = $tenant_id . '-excel';
        $filePath = "{$s3Directory}/{$excel_name}";
        $tempDirectory = storage_path("app/temp");
        $tempFilePath = "{$tempDirectory}/{$excel_name}";

        if (!file_exists($tempDirectory)) {
            mkdir($tempDirectory, 0755, true);
        }

        $writer->save($tempFilePath);

        Storage::disk('scaleway')->put($filePath, file_get_contents($tempFilePath));
        unlink($tempFilePath);

        return Storage::temporaryUrl($filePath, now()->addSeconds(3600));
    }

    function header(Worksheet $sheet, array $styleArray1)
    {
        $sheet->setCellValue('A1', 'Prénom');
        $sheet->setCellValue('B1', 'Nom');
        $sheet->setCellValue('C1', 'Téléphone');
        $sheet->setCellValue('D1', 'CIN');
        $sheet->setCellValue('E1', 'Email');
        $sheet->setCellValue('F1', 'Date de naissance');
        $sheet->setCellValue('G1', 'Lieu de naissance');
        $sheet->setCellValue('H1', 'Nationalité');
        $sheet->setCellValue('I1', 'Situation matrimoniale');
        $sheet->setCellValue('J1', 'Pays');
        $sheet->setCellValue('K1', 'Ville');
        $sheet->setCellValue('l1', 'Date de dernière visite');
        $sheet->setCellValue('M1', 'Nom d\'Organisme');
        $sheet->setCellValue('N1', 'Type d\'Affiliation');
        $sheet->setCellValue('O1', 'N° d\'Affiliation');
        $sheet->setCellValue('P1', 'Antécédent');
        $sheet->setCellValue('Q1', 'Allergies');
        $sheet->setCellValue('R1', 'Email du contact d\'urgence');
        $sheet->setCellValue('S1', 'Téléphone du contact d\'urgence');
        $sheet->setCellValue('T1', 'Notes');
        $sheet->setCellValue('U1', 'Médecins référents');
       

        $sheet->getStyle('A1:U1')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A1' . ':' . 'U1')->applyFromArray($styleArray1);

        foreach (range('A', 'U') as $columnID) {
            $sheet->getColumnDimension($columnID)
                ->setAutoSize(true);
        }

    }

    function body(Worksheet $sheet, int $i, $data)
    {
        $sheet->setCellValue('A' . $i, '' . $data['first_name']);
        $sheet->setCellValue('B' . $i, '' . $data['last_name']);
        $sheet->setCellValue('C' . $i, '\'' . $data['mobile']);
        $sheet->setCellValue('D' . $i, '' . $data['cin']);
        $sheet->setCellValue('E' . $i, '' . $data['email']);
        $sheet->setCellValue('F' . $i, '' . $data['birth_date']);
        $sheet->setCellValue('G' . $i, '' . $data['birth_place']);
        $sheet->setCellValue('H' . $i, '' . $data['nationality']);
        $sheet->setCellValue('I' . $i, '' . $data['marital_status']);
        $sheet->setCellValue('J' . $i, '' . $data['country']);
        $sheet->setCellValue('K' . $i, '' . $data['city']);
        $sheet->setCellValue('L' . $i, '' . $data['last_visit']);
        $sheet->setCellValue('M' . $i, '' . $data['organization']);
        $sheet->setCellValue('N' . $i, '' . $data['affiliation_type']);
        $sheet->setCellValue('O' . $i, '' . $data['affiliation_number']);
        $sheet->setCellValue('P' . $i, '' . $data['antecedents']);
        $sheet->setCellValue('Q' . $i, '' . $data['allergies']);
        $sheet->setCellValue('R' . $i, '' . $data['contact_email']);
        $sheet->setCellValue('S' . $i, '\'' . $data['contact_mobile']);
        $sheet->setCellValue('T' . $i, '' . $data['notes']);
        $sheet->setCellValue('U' . $i, '' . $data['doctor_referrals']);
        


        $sheet->getStyle('A' . $i . ':' . 'U' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
    }

    /**
     * @OA\Get(
     *     path="/api/tenant/risk_factors/patient/{id}",
     *     summary="Get List of Risk Factors",
     *     tags={"Patients"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Patient id"
     *     ),
     *     @OA\Response(response=200, description="successful operation"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     security={{"bearerAuth":{}}}
     * )
     *
     * @return Response
     */
    public function listRiskFactors(Request $request, $id)
    {
        $patient = Patient::find($id);
        if (!$patient) return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        if ($request->has('keyword')) {
            $risk_factors = RiskFactor::where('label', 'ilike', '%' . $request->keyword . '%')
                ->get();
        } else {
            $risk_factors = $patient->risk_factors;
        }
        $data = [];
        $data['data'] = [];
        if ($risk_factors) {
            foreach ($risk_factors as $risk_factor) {
                $data['data'][] = $this->riskFactorToArray($risk_factor);
            }
        }
        $data = array_merge($data, ['total' => count($risk_factors)]);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param RiskFactor $riskFactor
     * @return array
     */
    public function riskFactorToArray(RiskFactor $riskFactor)
    {
        return [
            'id' => $riskFactor->id,
            'name' => $riskFactor->label,
        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenent/risk_factors/patient/{id}",
     *   summary="add and assign risk factor",
     *   tags={"PATIENt"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Patient id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="risk_factor object",
     *         @OA\Parameter(name="risk_factor_id"),
     *         @OA\Parameter(name="label"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function addAndAssignRiskFactor(Request $request, $id)
    {
        $patient = Patient::find($id);

        if (!$patient) return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();

        if ($request->has('risk_factor_id') && !is_null($request->risk_factor_id)) {
            $isRiskFactorAlreadyAssigned = DB::table('patients_risk_factors')->where([
                ["patient_id", $id],
                ["risk_factor_id", $request->risk_factor_id]
            ])->exists();

            if ($isRiskFactorAlreadyAssigned) {
                return ResponseBuilder::asError(400)->withMessage('risk_factor_already_assigned')->build();
            }
            $patient->risk_factors()->attach($request->risk_factor_id);
            return ResponseBuilder::asSuccess()->withMessage('risk_factor_assigned_successfully')->build();
        }

        if ($request->has('name') && !is_null($request->name)) {
            $data = array('label' => $request->name);
            $risk_factor = RiskFactor::create($data);
            $patient->risk_factors()->attach($risk_factor->id);
            return ResponseBuilder::asSuccess()->withData(["message" => 'risk_factor_assigned_successfully', "id" => $risk_factor->id])->build();

        }
        return ResponseBuilder::asError(404)->withMessage('risk_factor_not_found')->build();


    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenent/risk_factors/patient/{id}",
     *   summary="detach risk factor",
     *   tags={"PATIENT"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Patient id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="risk_factor object",
     *         @OA\Parameter(name="risk_factor_id"),
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function deselectRiskFactor(Request $request, $id)
    {
        $patient = Patient::find($id);
        if (!$patient) return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        if ($request->has('risk_factor_id') && !is_null($request->risk_factor_id)) {
            $patient->risk_factors()->detach($request->risk_factor_id);
            return ResponseBuilder::asSuccess()->withMessage('risk_factor_deleted_successfully')->build();
        }
    }


    /**
     * @OA\Get(
     *     path="/api/tenant/patients/{id}/export-consultation-summary",
     *     summary="Get consultation summary for specific patient file",
     *     tags={"Patients"},
     *     @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          description="Patient id"
     *      ),
     *     @OA\Response(response=200, description="successful operation"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     security={{"bearerAuth":{}}}
     * )
     *
     * @return Response
     */
    public function exportConsultationSummary(Request $request, $id)
    {
        $patient = Patient::find($id);
        if (!$patient) return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();

        $consultations = Consultation::where('patient_id', $patient->id)->orderBy('created_at', 'desc')->get();

        $listData = [];
        $i = 0;
        foreach ($consultations as $consultation) {
            $prescriptions = $consultation->consultation_prescriptions;

            $biologies = [];
            $medicines = [];
            $exams = [];
            foreach ($prescriptions as $prescription) {
                $prescription_items_names = array_map(function ($item) {
                    return $item["name"];
                }, $prescription->prescription_items);

                if ($prescription->category === 'biologies') {
                    $biologies[] = implode(', ', $prescription_items_names);
                } else if ($prescription->category === 'medicines' || $prescription->category === 'parapharmacy_medicines') {
                    $medicines[] = implode(', ', $prescription_items_names);
                } else if ($prescription->category === 'exams') {
                    $exams[] = implode(', ', $prescription_items_names);
                }
            }

            $rData = [
                'id' => $i,
                'first_name' => $consultation->patient->first_name ?? null,
                'last_name' => $consultation->patient->last_name ?? null,
                'diagnostic' => $consultation->diagnostic ?? null,
                'created_at' => $consultation->created_at,
                'exams' => implode(', ', $exams),
                'biologies' => implode(', ', $biologies),
                'medicines' => implode(', ', $medicines),
            ];

            $listData[] = $rData;
            $i++;
        }

        $data = $listData;
        if (count($data) != 0) {
            $path = $this->consultation_summary_excel_generator($data, $patient->last_name);
            return ResponseBuilder::success(['url' => $path]);
        }
        return ResponseBuilder::success(['url' => $data]);
    }

    public function consultation_summary_excel_generator($data, $patient_last_name = null)
    {
        $styleArray1 = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ],
            'font' => [
                'bold' => true
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'argb' => 'D9D9D9'
                ]
            ]
        ];

        $data_length = count($data);
        $spreadsheet = new Spreadsheet();

        $spreadsheet->createSheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Summary');

        $this->consultation_summary_header($sheet, $styleArray1);

        $length = $data_length + 1;
        $j = 0;
        for ($i = 2; $i <= $length; $i++) {
            $rData = $data[$j];
            $this->consultation_summary_body($sheet, $i, $rData);
            $j++;
        }

        $writer = new Xlsx($spreadsheet);

        $tenant_id = tenant('id');
        $excelName = 'récap-consultations-' . $patient_last_name . '.xlsx';
        $s3Directory = $tenant_id . '-excel';
        $filePath = "{$s3Directory}/{$excelName}";
        $tempDirectory = storage_path("app/temp");
        $tempFilePath = "{$tempDirectory}/{$excelName}";

        if (!file_exists($tempDirectory)) {
            mkdir($tempDirectory, 0755, true);
        }

        $writer->save($tempFilePath);

        Storage::disk('scaleway')->put($filePath, file_get_contents($tempFilePath));
        unlink($tempFilePath);

        return Storage::temporaryUrl($filePath, now()->addSeconds(3600));
    }

    function consultation_summary_header(Worksheet $sheet, array $styleArray1)
    {
        $sheet->setCellValue('A1', '#');
        $sheet->setCellValue('B1', 'Prénom');
        $sheet->setCellValue('C1', 'Nom');
        $sheet->setCellValue('D1', 'Diagnostic');
        $sheet->setCellValue('E1', 'Créé le');
        $sheet->setCellValue('F1', 'Radiologie');
        $sheet->setCellValue('G1', 'Biologie');
        $sheet->setCellValue('H1', 'Pharmacie-Parapharmacie');

        $sheet->getStyle('A1:H1')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle('A1' . ':' . 'H1')->applyFromArray($styleArray1);

        foreach (range('A', 'H') as $columnID) {
            $sheet->getColumnDimension($columnID)
                ->setAutoSize(true);
        }

    }

    function consultation_summary_body(Worksheet $sheet, int $i, $data)
    {
        $created_at = $data['created_at']->format('d/m/Y h:m');

        $sheet->setCellValue('A' . $i, '' . $data['id']);
        $sheet->setCellValue('B' . $i, '' . $data['first_name']);
        $sheet->setCellValue('C' . $i, '' . $data['last_name']);
        $sheet->setCellValue('D' . $i, '' . $data['diagnostic']);
        $sheet->setCellValue('E' . $i, '' . $created_at);
        $sheet->setCellValue('F' . $i, '' . $data['exams']);
        $sheet->setCellValue('G' . $i, '' . $data['biologies']);
        $sheet->setCellValue('H' . $i, '' . $data['medicines']);

        $sheet->getStyle('A' . $i . ':' . 'H' . $i)->getAlignment()->setHorizontal('center')->setVertical('center');
    }

}
