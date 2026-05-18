<?php

namespace App\Api\Tenant\V2\Controllers;

use App\CustomParapharmacy;
use App\Http\Controllers\Controller;
use App\LastDosage;
use App\Models\Central\Parapharmacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CustomParapharmacyController extends Controller
{

    /**
     * Create a new EndoscopyController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:consultation-list|consultation-create|consultation-edit|consultation-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:consultation-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:consultation-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:consultation-delete', ['only' => ['destroy']]);
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($parapharmacy)
    {
        return [
            'id' => $parapharmacy->id,
            'name' => $parapharmacy->name,
            'code' => $parapharmacy->code,
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/custom/parapharmacies",
     *   tags={"CUSTOM_Parapharmacy"},
     *   summary="Get Custom Parapharmacy",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function index(Request $request)
    {
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'asc');
        $page = $request->query('page', 1);
        $customParapharmacies = CustomParapharmacy::orderBy($order_by, $order);
        $parapharmacies = Parapharmacy::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $customParapharmacies = $customParapharmacies->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                "%".$request->keyword . "%"
            );

            $parapharmacies = $parapharmacies->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                "%".$request->keyword . "%"
            );
        }

        $customParapharmacies = $customParapharmacies->paginate($offset, ['*'], 'page', $page);
        $parapharmacies = $parapharmacies->paginate($offset, ['*'], 'page', $page);

        $parapharmacyIds = array_merge(
            $parapharmacies->pluck('id')->toArray(),
            $customParapharmacies->pluck('id')->toArray()
        );

        $lastDosages = LastDosage::whereIn('medicine_id', $parapharmacyIds)
            ->whereIn('source_type', ['parapharmacy'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->keyBy(function ($item) {
                return $item->medicine_id . '-' . $item->source;
            });

        $listCustomParapharmacies = [];
        $listParapharmacies = [];

        foreach($parapharmacies as $key => $parapharmacy) {
            $listParapharmacies[$key] = $this->toArray($parapharmacy);
            $listParapharmacies[$key]['id_order']  = $parapharmacy['id']."-central";
            $listParapharmacies[$key]['source']  = 'central';
            $lastDosageKey = $listParapharmacies[$key]['id'] . '-central';
            $listParapharmacies[$key]['last_dosage']  = $lastDosages[$lastDosageKey]->value ?? null;
        }
        foreach($customParapharmacies as $key => $customParapharmacy) {
            $listCustomParapharmacies[$key] = $this->toArray($customParapharmacy);
            $listCustomParapharmacies[$key]['id_order']  = $customParapharmacy['id']."-tenant";
            $listCustomParapharmacies[$key]['source']  = 'tenant';
            $lastDosageKey = $listCustomParapharmacies[$key]['id'] . '-tenant';
            $listCustomParapharmacies[$key]['last_dosage']  = $lastDosages[$lastDosageKey]->value ?? null;
        }

        $allParapharmacies = array_merge($listCustomParapharmacies, $listParapharmacies);

        $data = $this->arrayToPaginate($allParapharmacies, $parapharmacies, $customParapharmacies, $order_by, $order, $offset);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }






    /**
     *
     * @OA\Post(
     *   path="/api/tenant/custom/parapharmacies",
     *   summary="Add Custom Parapharmacy",
     *   tags={"CUSTOM_Parapharmacy"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Custom Parapharmacy object",
     *         @OA\JsonContent(ref="#/components/schemas/CustomParapharmacyRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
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
            'name' => 'required|string',
            'code' => 'string',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        if ($request->has('code')) {
            $customParapharmacy = CustomParapharmacy::where([
                ['name', $request->name],
                ['code', $request->code]
            ])->first();
        } else {
            $customParapharmacy = CustomParapharmacy::where([
                ['name', $request->name]
            ])->first();
        }

        if ($customParapharmacy) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }

        $customParapharmacy = new CustomParapharmacy($request->all());

        $customParapharmacy->save();

        return ResponseBuilder::success($this->toArray($customParapharmacy));
    }


    /**
     * @OA\Schema(
     *     schema="UpdateCustomParapharmacyRequest",
     *     type="object",
     *     title="update Custom Parapharmacy Request",
     *     required={"name"},
     *     properties={
     *         @OA\Property(property="name", type="string")
     *     }
     * )
     * @OA\Patch(
     *   path="/api/tenant/custom/parapharmacies/{id}",
     *   summary="Update Custom Parapharmacy",
     *   tags={"CUSTOM_Parapharmacy"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="custom Parapharmacy id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update custom  Parapharmacy object",
     *         @OA\JsonContent(ref="#/components/schemas/UpdateCustomParapharmacyRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function update(Request $request, $id)
    {
        $customParapharmacy = CustomParapharmacy::find($id);
        if (!$customParapharmacy) return ResponseBuilder::asError(404)->withMessage('Parapharmacy_not_found')->build();

        $rules = [
            'name' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newParapharmacy = CustomParapharmacy::where([
            ['name', $request->name],
            ['code', $customParapharmacy->code]
        ])->first();

        if ($newParapharmacy) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $customParapharmacy->name = $request->name;
        $customParapharmacy->save();

        return ResponseBuilder::success($this->toArray($customParapharmacy));
    }

    /**
    * @OA\Delete(
    *   path="/api/tenant/custom/parapharmacies/{id}",
    *   summary="Delete a custom parapharmacy",
    *   tags={"CUSTOM_PARAPHARMACY"},
    *   @OA\Parameter(
    *       name="id",
    *       in="path",
    *       required=true,
    *       description="Custom parapharmacy ID to delete"
    *   ),
    *   @OA\Response(response=200, description="Parapharmacy deleted successfully"),
    *   @OA\Response(response=404, description="Parapharmacy not found"),
    *   @OA\Response(response=401, description="Unauthenticated"),
    *   @OA\Response(response=403, description="Forbidden"),
    *   security={{"bearerAuth":{}}}
    * )
    */
    public function destroy($id)
    {
        $customParapharmacy = CustomParapharmacy::find($id);

        if (!$customParapharmacy) {
            return ResponseBuilder::asError(404)->withMessage('Parapharmacy not found')->build();
        }

        if ($customParapharmacy->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('Parapharmacy deleted successfully')->build();
        } else {
            return ResponseBuilder::asError(500)->withMessage('An error happened while deleting Parapharmacy')->build();
        }
    }
}