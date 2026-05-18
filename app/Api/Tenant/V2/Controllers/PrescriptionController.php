<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Consultation;
use App\Http\Controllers\Controller;
use App\Prescription;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class PrescriptionController extends Controller
{


    public function __construct()
    {
        $this->middleware('permission:consultation-list|consultation-create|consultation-edit|consultation-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:consultation-create', ['only' => ['store']]);
        $this->middleware('permission:consultation-edit', ['only' => ['update']]);
        $this->middleware('permission:consultation-delete', ['only' => ['destroy']]);
    }
    
    /**
     *
     * @OA\Post(
     *   path="/api/tenant/consultations/{consultation_id}/prescriptions",
     *   summary="Add prescription",
     *   tags={"Prescription"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *     ),     
     *   @OA\RequestBody(
     *         required=true,
     *         description="prescription object",
     *         @OA\JsonContent(ref="#/components/schemas/PrescriptionRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $consultation_id
     * @param Request $request
     */
    public function store(int $consultation_id, Request $request)
    {
        $rules = [
            'therapy_indications' => 'string',
            'exams' => 'array',
            'medicines' => 'array',
            'biologies' => 'array',
            'anapaths' => 'array',
            'endoscopies' => 'array',
            'other_exams' => 'array',
            'exams_html' => 'string',
            'medicines_html' => 'string',
            'biologies_html' => 'string',
            'anapaths_html' => 'string',
            'endoscopies_html' => 'string',
            'other_exams_html' => 'string',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $consultation = Consultation::find($consultation_id);
        $prescription = $consultation->prescriptions()->create($request->all());

        if ($prescription->save()) {
            return ResponseBuilder::asSuccess(200)->withData($prescription->toArray())->build();
        }

        return ResponseBuilder::asError(500)->withMessage('an Error happened while saving the prescription.')->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/consultations/{consultation_id}/prescriptions",
     *   summary="show prescription",
     *   tags={"Prescription"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param $consultation_id
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function show(int $consultation_id)
    {
        $prescription = Prescription::firstWhere('consultation_id', $consultation_id);
        if (!$prescription) {
            return ResponseBuilder::asError(404)->withMessage('prescription not found')->build();
        }

        return ResponseBuilder::success($this->toArray($prescription));
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/consultations/{consultation_id}/prescriptions",
     *   summary="update prescription",
     *   tags={"Prescription"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *   ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Prescription object",
     *         @OA\JsonContent(ref="#/components/schemas/PrescriptionRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $consultation_id
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function update(int $consultation_id, Request $request)
    {
        $rules = [
            'therapy_indications' => 'string',
            'exams' => 'array',
            'medicines' => 'array',
            'biologies' => 'array',
            'anapaths' => 'array',
            'endoscopies' => 'array',
            'other_exams' => 'array',
            'exams_html' => 'string',
            'medicines_html' => 'string',
            'biologies_html' => 'string',
            'anapaths_html' => 'string',
            'endoscopies_html' => 'string',
            'other_exams_html' => 'string',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        $prescription = Prescription::firstWhere('consultation_id', $consultation_id);
        if (!$prescription) {
              return ResponseBuilder::asError(404)->withMessage('prescription not found')->build();
        }
        
        $prescription->update($request->all());

        if ($prescription->save()) {
            return ResponseBuilder::asSuccess(200)->withData($prescription->toArray())->build();
        }

        return ResponseBuilder::asError(500)->withMessage('an Error happened while saving the prescription.')->build();
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/tenant/consultations/{consultation_id}/prescriptions",
     *   summary="delete prescription",
     *   tags={"Prescription"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $consultation_id
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function destroy(int $consultation_id)
    {
        $prescription = Prescription::firstWhere('consultation_id', $consultation_id);
        if (!$prescription) {
            return ResponseBuilder::asError(404)->withMessage('prescription not found')->build();
        }

        if ($prescription->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('prescription deleted successfully')->build();
        }

        return ResponseBuilder::asError(500)->withMessage('an Error happened while deleting the prescription.')->build();
    }

    /**
     * Prescription toArray.
     *
     */
    public function toArray($prescription)
    {
        $result = [
            'consultation_id' => $prescription->consultation_id,
            'therapy_indications' => $prescription->therapy_indications,
            'exams' => $prescription->exams,
            'biologies' => $prescription->biologies,
            'anapaths' => $prescription->anapaths,
            'endoscopies' => $prescription->endoscopies,
            'medicines' => $prescription->medicines,
            'other_exams' => $prescription->other_exams,
            'exams_html' => $prescription->exams_html,
            'medicines_html' => $prescription->medicines_html,
            'biologies_html' => $prescription->biologies_html,
            'anapaths_html' => $prescription->anapaths_html,
            'endoscopies_html' => $prescription->endoscopies_html,
            'other_exams_html' => $prescription->other_exams_html,
        ];

        return $result;
    }
}
