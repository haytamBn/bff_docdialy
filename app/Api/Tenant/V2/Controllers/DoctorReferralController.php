<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\DoctorReferral;
use App\Patient;
use App\PatientDoctorReferral;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class DoctorReferralController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     */
    public function __construct()
    {
        $this->middleware('permission:patient-list', ['only' => ['show', 'index', 'listDoctorReferrals']]);
        $this->middleware('permission:patient-create', ['only' => ['store', 'show']]);
        $this->middleware('permission:patient-edit', ['only' => ['update']]);
        $this->middleware('permission:patient-delete', ['only' => ['destroy']]);
    }

    /**
     * @OA\Get(
     *   path="/api/tenant/patients/{patient_id}/doctor-referrals",
     *   summary="Get all doctor referrals of a specific patient",
     *   tags={"DoctorReferral"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param Request $request
     */
    public function index(Request $request, $patient_id)
    {
        $offset = $request->query('offset', 5);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $patient_doctor_referrals = PatientDoctorReferral::with([
            'doctorReferral'
        ])->where('patient_id', $patient_id);

        $list_patient_doctor_referrals = $patient_doctor_referrals->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);
        foreach ($list_patient_doctor_referrals as $key => $patient_doctor_referral) {
            $list_patient_doctor_referrals[$key] = $patient_doctor_referral->toArray();
        }

        return ResponseBuilder::asSuccess()->withData($list_patient_doctor_referrals->toArray())->build();
    }

    /**
     * @OA\Get(
     *   path="/api/tenant/doctor-referrals",
     *   summary="Get all doctor referrals for a specific patient",
     *   tags={"DoctorReferral"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param Request $request
     */
    public function listDoctorReferrals(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $keyword = $request->filled('keyword') ? $request->keyword : null;

        $doctor_referrals = DoctorReferral::query()
            ->where('tenant_id', tenant('id'));

        if ($keyword) {
            $doctor_referrals = $doctor_referrals->where(
                DB::raw("CONCAT(first_name, ' ', last_name)"),
                'ILIKE',
                "%" . $keyword . "%"
            );
        }

        $list_doctor_referrals = $doctor_referrals->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);
        foreach ($list_doctor_referrals as $key => $doctor_referral) {
            $list_doctor_referrals[$key] = $doctor_referral->toArray();
        }

        return ResponseBuilder::asSuccess()->withData($list_doctor_referrals->toArray())->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/patients/{patient_id}/doctor-referrals",
     *   summary="Add doctor-referrals",
     *   tags={"DoctorReferral"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="DoctorReferral object",
     *         @OA\JsonContent(ref="#/components/schemas/DoctorReferralRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $patient_id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function store($patient_id, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $doctor_referral_id = $request->doctor_referral_id;

        $rules = [
            'doctor_referral_id' => 'nullable|integer',
            'comment' => 'nullable|string',
        ];

        if (!$doctor_referral_id) {
            $rules['first_name'] = 'required|string';
            $rules['last_name'] = 'required|string';
            $rules['speciality_id'] = 'required|integer';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $patient = Patient::find($patient_id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        }

        if (!$doctor_referral_id) {
            $doctor_referral = DoctorReferral::firstOrCreate(
                [
                    'first_name' => $request->first_name,
                    'last_name' => $request->last_name,
                    'speciality_id' => $request->speciality_id,
                    'tenant_id' => tenant('id'),
                    'tenant_doctor_id' => auth()->id(),
                ]
            );
            $doctor_referral_id = $doctor_referral->id;
        }

        $patient->doctorReferrals()->firstOrCreate([
            'doctor_referral_id' => $doctor_referral_id
        ], [
            'comment' => $request->comment ?? null,
        ]);

        return ResponseBuilder::asSuccess()->withMessage('patient_successfully_referred_to_a_doctor')->build();
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/doctor-referrals/{doctor_referral_id}",
     *   summary="Update doctor-referrals",
     *     @OA\Parameter(
     *         name="DoctorReferral id",
     *         in="path",
     *         required=true,
     *         description="DoctorReferral id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Note object",
     *         @OA\JsonContent(ref="#/components/schemas/DoctorReferralRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $patient_id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function update(Request $request, $doctor_referral_id): \Symfony\Component\HttpFoundation\Response
    {
        $rules = [
            'first_name' => 'nullable|string',
            'last_name' => 'nullable|string',
            'speciality_id' => 'nullable|integer',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $doctor_referral = DoctorReferral::find($doctor_referral_id);
        if (!$doctor_referral) {
            return ResponseBuilder::asError(404)->withMessage('doctor_referral_not_found')->build();
        }
        $doctor_referral->update($request->only(['first_name', 'last_name', 'speciality_id']));

        return ResponseBuilder::asSuccess(200)
            ->withData($doctor_referral->toArray())
            ->withMessage('doctor_referral_updated_successfully')->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenant/patients/{patient_id}/doctor-referrals/{doctor_referral_id}",
     *   summary="Delete doctor-referrals",*
     *    @OA\Parameter(
     *         name="patient_id",
     *         in="path",
     *         required=true,
     *         description="patient id"
     *     ),
     *    @OA\Parameter(
     *         name="doctor_referral_id",
     *         in="path",
     *         required=true,
     *         description="doctor_referral id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function destroy($patient_id, $doctor_referral_id): \Symfony\Component\HttpFoundation\Response
    {
        $patient = Patient::find($patient_id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        }

        $patient_doctor_referral = PatientDoctorReferral::find($doctor_referral_id);
        if (!$patient_doctor_referral) {
            return ResponseBuilder::asError(404)->withMessage('doctor_referral_not_found_for_patient')->build();
        }

        $patient_doctor_referral->delete();

        return ResponseBuilder::asSuccess(200)->withMessage('doctor_referral_detached_successfully')->build();

    }

}
