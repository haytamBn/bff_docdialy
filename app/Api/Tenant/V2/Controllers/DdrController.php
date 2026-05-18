<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Ddr;
use App\Http\Controllers\Controller;
use App\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;


/**
 * Class DdrController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Ddr",
 *     description="API Endpoints of ddr setting"
 * )
 */
class DdrController extends Controller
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

        $ddrs = $patient
            ->ddrs()
            ->where([
                'patient_id' => $patientId,
            ])
            ->orderBy($order_by, $order)
            ->paginate($offset);
        $data = array_merge($ddrs->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    public function getPatientById($id)
    {
        return Patient::find($id);
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/patients/{patientId}/ddrs",
     *   summary="Add Ddr",
     *   tags={"Ddr"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Ddr object",
     *         @OA\JsonContent(ref="#/components/schemas/DdrRequest")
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
            'cycle' => 'required',
            'dpr' => 'required|date',
            'dpo' => 'nullable|date',
            'comment' => 'nullable|string',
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
        $result = $patient->ddrs()->create($data);
        tenantCacheFlush('patients_show:id:' . $patientId);

        return ResponseBuilder::asSuccess(200)->withData($result->toArray())->build();
    }

    public function convertRequest(Request $request): array
    {
        $data = $request->all();
        $data['ddr'] = Carbon::parse($data['ddr'])->timestamp;
        $data['dpr'] = Carbon::parse($data['dpr'])->timestamp;
        $data['dpo'] = Carbon::parse($data['dpo'])->timestamp;
        return $data;
    }

    /**
     * Display the specified patient ddr.
     *
     * @param Patient $patientId
     */
    public function show($patientId, $id)
    {
        $ddr = Ddr::where('id', $id)->first();

        return ResponseBuilder::success($ddr);
    }

    /**
     * Update the specified patient ddr in storage.
     *
     * @param Request $request
     * @param Patient $patientId
     * @return Response
     */
    public function update(Request $request, $patientId, $id): Response
    {
        $rules = [
            'ddr' => 'required|date',
            'cycle' => 'required',
            'dpr' => 'required|date',
            'dpo' => 'nullable|date',
            'comment' => 'nullable|string',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $data = $this->convertRequest($request);
        $ddr = Ddr::find($id);
        if ($ddr) {
            $ddr->update($data);
        } else {
            return ResponseBuilder::error(404, [], 'ddr_not_found');
        }

        return ResponseBuilder::asSuccess(200)->build();
    }

}