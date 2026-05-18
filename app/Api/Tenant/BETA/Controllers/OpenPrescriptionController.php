<?php

namespace App\Api\Tenant\BETA\Controllers;

use App\Http\Controllers\Controller;
use App\OpenPrescription;
use App\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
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
     *   path="/api/tenant/beta/open-prescriptions/{id}",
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
    $offset = $request->query('offset', 10);
    $page = $request->query('page', 1);
    $order_by = $request->query('order_by', 'updated_at');
    $order = $request->query('order', 'desc');

    $patient = Patient::find($id);
    if (!$patient) {
        return ResponseBuilder::asError(404)->withMessage('patient_not_found')->build();
    }

    $prescriptions = OpenPrescription::orderBy($order_by, $order)
        ->where('patient_id', $patient->id);

    if ($request->has('keyword')) {
        $prescriptions = $prescriptions->where(
            DB::raw("CONCAT(name, ' ', prescription_items)"),
            'ILIKE',
            "%" . $request->keyword . "%"
        );
    }

    
    if ($request->filled('start_date')) {
    $start = Carbon::createFromTimestamp((int) $request->query('start_date'));
    $prescriptions->whereDate('open_prescriptions.created_at', '>=', $start);

    }

    if ($request->filled('end_date')) {
    $end = Carbon::createFromTimestamp((int) $request->query('end_date'));
    $prescriptions->whereDate('open_prescriptions.created_at', '<=', $end);

    }

    $list_open_prescriptions = $prescriptions
        ->orderBy($order_by, $order)
        ->paginate($offset, ['*'], 'page', $page);

    foreach ($list_open_prescriptions as $key => $prescription) {
        $list_open_prescriptions[$key] = $this->toArray($prescription);
    }

    $data = array_merge(
        $list_open_prescriptions->toArray(),
        ['order_by' => $order_by, 'order' => $order]
    );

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
}
