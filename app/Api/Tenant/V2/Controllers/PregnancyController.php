<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;


/**
 * Class PregnancyController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Pregnancy",
 *     description="API Endpoints of Pregnancy setting"
 * )
 */
class PregnancyController extends Controller
{

    /**
     * Display a listing of the resource.
     *
     * @param $patient_id
     * @param Request $request
     * @return Response
     */
    public function index(Request $request, $patientId)
    {
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $patient = $this->getPatientById($patientId);

        if (!$patient) {
            return ResponseBuilder::error(404, [], 'patient_not_found');
        }

        $pregnancies = $patient
            ->pregnancies()
            ->where([
                'patient_id' => $patientId,
                'archive' => true
            ])
            ->orderBy($order_by, $order)
            ->paginate($offset);
        $data = array_merge($pregnancies->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    public function getPatientById($id)
    {
        return Patient::find($id);
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/pregnancy",
     *   summary="Add pregnancy",
     *   tags={"Pregnancy"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="pregnancy object",
     *         @OA\JsonContent(ref="#/components/schemas/PregnancyRequest")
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
    public function store(Request $request, $patientId): Response
    {
        $rules = [
            'ddr' => 'required|date',
            'ddg' => 'required|date',
            'dpa' => 'required|date',
            'dra' => 'nullable|date',
            'children_nb' => 'nullable|integer',
            'genders' => 'array',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $patient = $this->getPatientById($patientId);

        if (!$patient) {
            return ResponseBuilder::error(404, [], 'patient_not_found');
        }
        $data = $this->convertRequest($request);
        $result = $patient->pregnancies()->create($data);

        return ResponseBuilder::asSuccess(200)->withData($result->toArray())->build();
    }

    public function convertRequest(Request $request): array
    {
        $data = $request->all();
        $data['ddr'] = Carbon::parse($data['ddr'])->timestamp;
        $data['ddg'] = Carbon::parse($data['ddg'])->timestamp;
        $data['dpa'] = Carbon::parse($data['dpa'])->timestamp;

        if ($request->has('dra') && $request->filled('dra')) {
            $data['dra'] = Carbon::parse($data['dra'])->timestamp;
            $data['archive'] = true;
        } else {
            unset($data['dra']);
        }

        if ($request->has('children_nbr') && $request->filled('children_nbr')) {
            $data['children_nbr'] = $request->children_nbr;
        } else {
            $data['children_nbr'] = 1;
        }

        return $data;
    }

    /**
     * archive the specified patient pregnancy.
     *
     * @param Request $request
     * @param Patient $patientId
     * @return Response
     */
    public function archive(Request $request, $patientId, $id): Response
    {
        $patient = $this->getPatientById($patientId);

        if (!$patient) {
            return ResponseBuilder::error(404, [], 'patient_not_found');
        }

        $pregnancy = $patient->pregnancies()->find($id);

        if ($pregnancy) {
            $pregnancy->update(['archive' => true]);
        }

        return ResponseBuilder::asSuccess(200)->build();
    }

    /**
     * Update the specified patient pregnancy in storage.
     *
     * @param Request $request
     * @param Patient $patientId
     * @return Response
     */
    public function update(Request $request, $patientId, $id): Response
    {
        $rules = [
            'ddr' => 'required|date',
            'ddg' => 'required|date',
            'dpa' => 'required|date',
            'dra' => 'nullable|date',
            'children_nb' => 'nullable|integer',
            'genders' => 'array',
            'archive' => 'nullable|boolean',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $patient = $this->getPatientById($patientId);

        if (!$patient) {
            return ResponseBuilder::error(404, [], 'patient_not_found');
        }

        $data = $this->convertRequest($request);
        $pregnancies = $patient->pregnancies();
        $pregnancies = $pregnancies->find($id);
        if ($pregnancies) {
            $pregnancies->update($data);
        } else {
            return ResponseBuilder::error(404, [], 'pregnancies_not_found');
        }

        return ResponseBuilder::asSuccess(200)->build();
    }

    /**
     * Display the specified patient pregnancy.
     *
     * @param Patient $patientId
     */
    public function show($patientId)
    {
        $patient = $this->getPatientById($patientId);

        if (!$patient) {
            return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
        }

        $pregnancy = $patient
            ->pregnancies()
            ->where('archive', false)
            ->first();

        return ResponseBuilder::success($pregnancy);
    }
}