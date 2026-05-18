<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\PrescriptionTemplate;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class PrescriptionTemplateController extends Controller
{

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:setting-list|setting-create|setting-edit|setting-delete', ['only' => ['store']]);
        $this->middleware('permission:setting-create', ['only' => ['store']]);
        $this->middleware('permission:setting-edit', ['only' => ['update']]);
        $this->middleware('permission:setting-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/templates",
     *   summary="list all prescriptions templates for connected doctor",
     *   tags={"PrescriptionTemplate"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $search_ids = [$user->id];
        $parents_ids = $user->parents->pluck('id')->toArray();

        if (!empty($parents_ids)) {
            $search_ids = array_merge($search_ids, $parents_ids);
        }

        $page = $request->query('page', 1);
        $patient_id = $request->query('patient_id', null);
        $offset = $request->query('offset', 12);
        $order_by = $request->query('order_by', 'name');
        $order = $request->query('order', 'asc');
        $prescriptionTemplates = PrescriptionTemplate::whereIn('doctor_id', $search_ids)
            ->orderBy('created_at', 'desc')->orderBy($order_by, $order);

        if ($request->has('category') && $request->filled('category')) {
            $search = strtolower($request->category);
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
            } elseif (str_contains("parapharmacies", $search) || str_contains("parapharmacie", $search)) {
                $search = "parapharmacies";
            } elseif (str_contains("parapharmacy_medicines", $search) || str_contains("parapharmacy_medicines", $search)) {
                $search = "parapharmacy_medicines";
            }

            $prescriptionTemplates = $prescriptionTemplates->where('category', $search);
        }

        if ($request->has('keyword') && $request->filled('keyword')) {
            $prescriptionTemplates = $prescriptionTemplates->where(
                DB::raw("name"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $listTemplates = $prescriptionTemplates->paginate($offset, ['*'], 'page', $page);
        foreach ($listTemplates as $key => $prescriptionTemplate) {
            $listTemplates[$key] = $this->toArray($prescriptionTemplate);
        }
        $data = array_merge($listTemplates->toArray(), ['order_by' => $order_by, 'order' => $order]);
        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     * PrescriptionTemplate toArray.
     */
    public function toArray($prescriptionTemplate): array
    {
        $result = [
            'id' => $prescriptionTemplate->id,
            'doctor_id' => $prescriptionTemplate->doctor_id,
            'name' => $prescriptionTemplate->name,
            'content' => $prescriptionTemplate->content,
            'category' => $prescriptionTemplate->category,
            'prescription_items' => $prescriptionTemplate->prescription_items,
            'selected_items' => $prescriptionTemplate->selected_items,
        ];

        return $result;
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/config/templates",
     *   summary="Add prescription template",
     *   tags={"PrescriptionTemplate"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="prescription template object",
     *         @OA\JsonContent(ref="#/components/schemas/PrescriptionTemplateRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function store(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }
        $rules = [
            'content' => 'string',
            'name' => 'required|string',
            'prescription_items' => 'array',
            'selected_items' => 'array',
            'category' => 'string|in:biologies,exams,medicines,endoscopies,explorations,anapaths,other,parapharmacies,parapharmacy_medicines',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }


        $request['doctor_id'] = $user->id;
        $prescriptionTemplate = PrescriptionTemplate::create($request->all());
        if ($prescriptionTemplate->save()) {
            return ResponseBuilder::asSuccess(200)->withData($prescriptionTemplate->toArray())->build();
        }
        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_saving_the_prescriptionTemplate.')->build();

    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/templates/{id}",
     *   summary="show prescription template",
     *   tags={"PrescriptionTemplate"},
     *   @OA\Parameter(
     *         name="consultation_id",
     *         in="path",
     *         required=true,
     *         description="consultation id"
     *   ),
     *  @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="prescription document id"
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
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function show($id): \Symfony\Component\HttpFoundation\Response
    {

        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }
        $prescriptionTemplate = PrescriptionTemplate::firstWhere([
            ['id', $id],
            ['doctor_id', $user->id]
        ]);
        if (!$prescriptionTemplate) {
            return ResponseBuilder::asError(404)->withMessage('prescription_not_found')->build();
        }

        return ResponseBuilder::success($this->toArray($prescriptionTemplate));
    }

    /**
     *
     * @OA\Put( path="/api/tenant/config/templates/{id}",
     *   summary="update prescription template",
     *   tags={"PrescriptionTemplate"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="template id"
     *   ),
     *   @OA\RequestBody(
     *         required=true,
     *         description="Prescription Template object",
     *         @OA\JsonContent(ref="#/components/schemas/PrescriptionTemplateRequest")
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
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }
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


        $prescriptionTemplate = PrescriptionTemplate::firstWhere([
            ['id', $id],
            ['doctor_id', $user->id]
        ]);
        if (!$prescriptionTemplate) {
            return ResponseBuilder::asError(404)->withMessage('prescriptionDocument_not_found')->build();
        }

        $prescriptionTemplate->update($request->all());

        if ($prescriptionTemplate->save()) {
            return ResponseBuilder::asSuccess(200)->withData($this->toArray($prescriptionTemplate))->build();
        }
        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_saving_the_prescriptionTemplate.')->build();

    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/tenant/config/templates/{id}",
     *   summary="delete prescription template",
     *   tags={"PrescriptionTemplate"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="prescription template id"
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


        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }
        $prescriptionTemplate = PrescriptionTemplate::firstWhere([
            ['id', $id],
            ['doctor_id', $user->id]
        ]);
        if (!$prescriptionTemplate) {
            return ResponseBuilder::asError(404)->withMessage('prescriptionTemplate_not_found')->build();
        }

        if ($prescriptionTemplate->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('prescriptionTemplate_deleted_successfully')->build();
        }
        return ResponseBuilder::asError(500)->withMessage('an_Error_happened_while_deleting_the_prescriptionTemplate.')->build();

    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/forms/documents/download",
     *   summary="download image for form",
     *   tags={"PrescriptionTemplate"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not Found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function downloadDocument(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $rules = [
            'file_path' => 'required|string',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $file_path = $request->query('file_path');
        if (Storage::exists($file_path)) {
            $temp_url = Storage::temporaryUrl($file_path, now()->addSeconds(3600));

            return ResponseBuilder::success(['path' => $temp_url]);
        }

        return ResponseBuilder::asError(404)->withMessage('file_not_found')->build();
    }

}
