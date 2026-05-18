<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\OpenPrescription;
use App\Patient;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

/**
 * Class OpenPrescriptionController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="OpenPrescription",
 *     description="API Endpoints of OpenPrescriptionController"
 * )
 */
class OpenPrescriptionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:consultation-list|consultation-create|consultation-edit|consultation-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:consultation-create', ['only' => ['store']]);
        $this->middleware('permission:consultation-edit', ['only' => ['update']]);
        $this->middleware('permission:consultation-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/open-prescriptions/{id}",
     *   summary="list all open prescriptions templates for connected doctor",
     *   tags={"OpenPrescription"},
     *
     *   @OA\Parameter(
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
    public function index($id, Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $patient = Patient::find($id);
        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient not found')->build();
        }

        if ($request->has('keyword')) {
            $prescriptions = OpenPrescription::orderBy('updated_at', 'desc')->where([
                ['patient_id', $patient->id],
            ])->where(
                DB::raw("CONCAT(name, ' ', prescription_items)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            )->get();
        } else {
            $prescriptions = OpenPrescription::orderBy('updated_at', 'desc')->where([
                ['patient_id', $patient->id],
            ])->get();
        }

        $data = [];
        foreach ($prescriptions as $prescription) {
            $data[] = $this->toArray($prescription);
        }

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     * OpenPrescription toArray.
     */
    public function toArray($prescription): array
    {
        $result = [
            'id' => $prescription->id,
            'patient_id' => $prescription->patient_id,
            'name' => $prescription->name,
            'content' => $prescription->content,
            'category' => $prescription->category,
            'prescription_items' => $prescription->prescription_items,
            'selected_items' => $prescription->selected_items,
            'created_at' => (new \DateTime($prescription->created_at))->getTimestamp(),
            'updated_at' => (new \DateTime($prescription->updated_at))->getTimestamp(),
        ];

        return $result;
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/open-prescriptions",
     *   summary="Add open prescription v2",
     *   tags={"Open Prescription"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="open prescription object",
     *         @OA\JsonContent(ref="#/components/schemas/OpenPrescriptionRequest")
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
    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $rules = [
            'patient_id' => 'required',
            'content' => 'string',
            'name' => 'nullable|string',
            'prescription_items' => 'array',
            'selected_items' => 'array',
            'category' => 'string|in:biologies,exams,medicines,endoscopies,explorations,anapaths,other,parapharmacies,parapharmacy_medicines',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $prescription = new OpenPrescription($request->all());

        if ($prescription->save()) {
            return ResponseBuilder::asSuccess(200)->withData($prescription->toArray())->build();
        }

        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_saving_the_prescription.')->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/open-prescriptions/show/{id}",
     *   summary="show open prescription v2",
     *   tags={"Open Prescription"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="open prespcription id"
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function show($id): \Symfony\Component\HttpFoundation\Response
    {
        $prescription = OpenPrescription::find($id);
        if (!$prescription) {
            return ResponseBuilder::asError(404)->withMessage('prescription_not_found')->build();
        }

        return ResponseBuilder::success($this->toArray($prescription));
    }

    /**
     *
     * @OA\Put( path="/api/tenant/open-prescriptions/{id}",
     *   summary="update prescription v2",
     *   tags={"Open Prescription"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="open prescription id"
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Open prescription  object",
     *         @OA\JsonContent(ref="#/components/schemas/OpenPrescriptionRequest")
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
    public function update($id, Request $request): \Symfony\Component\HttpFoundation\Response
    {

        $rules = [
            'name' => 'string',
            'content' => 'string',
            'prescription_items' => 'array',
            'selected_items' => 'array',
            'category' => 'string|in:biologies,exams,medicines,endoscopies,explorations,anapaths,other,parapharmacies,parapharmacy_medicines',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $prescription = OpenPrescription::find($id);
        if (!$prescription) {
            return ResponseBuilder::asError(404)->withMessage('prescription_not_found')->build();
        }

        $prescription->update($request->all());

        if ($prescription->save()) {
            return ResponseBuilder::asSuccess(200)->withData($this->toArray($prescription))->build();
        }
        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_saving_the_prescription.')->build();

    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/tenant/open-prescriptions/{id}",
     *   summary="delete open prescription v2",
     *   tags={"Open Prescription"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="prescription  id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function destroy($id): \Symfony\Component\HttpFoundation\Response
    {
        $prescription = OpenPrescription::find($id);
        if (!$prescription) {
            return ResponseBuilder::asError(404)->withMessage('prescription_not_found')->build();
        }

        if ($prescription->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('prescription_deleted_successfully')->build();
        }
        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_deleting_the_prescription.')->build();

    }
}
