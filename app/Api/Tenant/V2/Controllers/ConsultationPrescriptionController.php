<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Consultation;
use App\ConsultationPrescription;
use App\Http\Controllers\Controller;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class ConsultationPrescriptionController extends Controller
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
     *   path="/api/tenant/consultations/{consultation_id}/consultation_prescriptions",
     *   summary="list all prescriptions templates for connected doctor",
     *   tags={"ConsultationPrescription"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index(int $consultation_id,Request $request): \Symfony\Component\HttpFoundation\Response
    {

        $page = $request->query('page', 1);
        $offset = $request->query('offset', 12);
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'asc');
       $prescriptions = ConsultationPrescription::where([
            ['consultation_id',  $consultation_id,],
        ])->orderBy('created_at', 'desc')->orderBy($order_by, $order);
        if ($request->has('keyword') && $request->filled('keyword')) {
            $search = strtolower($request->keyword);
            if (str_contains("biologies", $search) || str_contains("biologie", $search)) {
                $search = "biologies";
            } elseif (str_contains("exams", $search) || str_contains("radiologie", $search)) {
                $search = "exams";
            } elseif (str_contains("medicines", $search) || str_contains("pharmacie", $search)) {
                $search = "medicines";
            } elseif (str_contains("endoscopies", $search) || str_contains("endoscopie", $search)) {
                $search = "endoscopies";
            } elseif (str_contains("explorations", $search) || str_contains("exploration", $search)) {
                $search = "explorations";
            } elseif (str_contains("anapaths", $search) || str_contains("anapath", $search)) {
                $search = "anapaths";
            } elseif (str_contains("parapharmacy_medicines", $search) || str_contains("parapharmacy_medicine", $search)) {
                $search = "parapharmacy_medicines";
            }

            $prescriptions = $prescriptions->where('category', $search)->orWhere(
                DB::raw("name"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }
        $listPrescriptions = $prescriptions->paginate($offset, ['*'], 'page', $page);
        foreach ($listPrescriptions as $key => $prescription) {
            $listPrescriptions[$key] = $this->toArray($prescription);
        }
        $data = array_merge($listPrescriptions->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }


    /**
     *
     * @OA\Post(
     *   path="/api/tenant/consultations/{consultation_id}/consultation_prescriptions",
     *   summary="Add prescription v2",
     *   tags={"Prescription"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *     ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="consultation prescription object",
     *         @OA\JsonContent(ref="#/components/schemas/ConsultationPrescriptionRequest")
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
    public function store(int $consultation_id,Request $request): \Symfony\Component\HttpFoundation\Response
    {

        $rules = [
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

        $consultation = Consultation::find($consultation_id);
        if($consultation){
            $prescription = $consultation->consultation_prescriptions()->create($request->all());
            if ($prescription->save()) {
                return ResponseBuilder::asSuccess(200)->withData($prescription->toArray())->build();
            }
        }

        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_saving_the_prescription.')->build();

    }

    /**
     * ConsultationPrescription toArray.
     */
    public function toArray($prescription): array
    {
        $result = [
            'id' => $prescription->id,
            'consultation_id' => $prescription->consultation_id,
            'name' => $prescription->name,
            'content' => $prescription->content,
            'category' => $prescription->category,
            'prescription_items' => $prescription->prescription_items,
            'selected_items' => $prescription->selected_items,
        ];

        return $result;
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/consultations/consultation_prescriptions/{id}",
     *   summary="show prescription v2",
     *   tags={"Prescription"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="consultation prespcription id"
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
        $consultationPrescription = ConsultationPrescription::find($id);
        if (!$consultationPrescription) {
            return ResponseBuilder::asError(404)->withMessage('prescription_not_found')->build();
        }

        return ResponseBuilder::success($this->toArray($consultationPrescription));
    }


    /**
     *
     * @OA\Put( path="/api/tenant/consultations/consultation_prescriptions/{id}",
     *   summary="update prescription v2",
     *   tags={"Prescription"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="prescription id"
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Prescription  object",
     *         @OA\JsonContent(ref="#/components/schemas/ConsultationPrescriptionRequest")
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


        $consultationPrescription = ConsultationPrescription::find($id);
        if (!$consultationPrescription) {
            return ResponseBuilder::asError(404)->withMessage('prescription_not_found')->build();
        }

        $consultationPrescription->update($request->all());

        if ($consultationPrescription->save()) {
            return ResponseBuilder::asSuccess(200)->withData($this->toArray($consultationPrescription))->build();
        }
        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_saving_the_prescription.')->build();

    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/tenant/consultations/consultation_prescriptions/{id}",
     *   summary="delete prescription v2",
     *   tags={"Prescription"},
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
        $consultationPrescription = ConsultationPrescription::find($id);
        if (!$consultationPrescription) {
            return ResponseBuilder::asError(404)->withMessage('prescription_not_found')->build();
        }

        if ($consultationPrescription->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('prescription_deleted_successfully')->build();
        }
        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_deleting_the_prescription.')->build();

    }



}
