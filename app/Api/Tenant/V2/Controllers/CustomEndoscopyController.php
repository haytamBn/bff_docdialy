<?php

namespace App\Api\Tenant\V2\Controllers;

use App\CustomEndoscopy;
use App\Http\Controllers\Controller;
use App\Models\Central\Endoscopy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CustomEndoscopyController extends Controller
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
    public function toArray($endoscopy)
    {
        return [
            'id' => $endoscopy->id,
            'name' => $endoscopy->name,
            'code' => $endoscopy->code,
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/custom/endoscopies",
     *   tags={"CUSTOM_Endoscopy"},
     *   summary="Get Custom Endoscopies",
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
        $customEndoscopies = CustomEndoscopy::orderBy($order_by, $order);
        $endoscopies = Endoscopy::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $customEndoscopies = $customEndoscopies->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                $request->keyword . "%"
            );

            $endoscopies = $endoscopies->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                $request->keyword . "%"
            );
        }

        $custom_endoscopies = $customEndoscopies->paginate($offset, ['*'], 'page', $page);
        $endoscopies = $endoscopies->paginate($offset, ['*'], 'page', $page);

        $listCustomEndoscopies = [];
        $listEndoscopies = [];

        foreach($endoscopies as $key => $endoscopy) {
            $listEndoscopies[$key] = $this->toArray($endoscopy);
            $listEndoscopies[$key]['id_order']  = $endoscopy['id']."-central";
            $listEndoscopies[$key]['source']  = 'central';
        }
        foreach($custom_endoscopies as $key => $custom_endoscopy) {
            $listCustomEndoscopies[$key] = $this->toArray($custom_endoscopy);
            $listCustomEndoscopies[$key]['id_order']  = $custom_endoscopy['id']."-tenant";
            $listCustomEndoscopies[$key]['source']  = 'tenant';
        }

        $allEndoscopies = array_merge($listCustomEndoscopies, $listEndoscopies);
        $data = $this->arrayToPaginate($allEndoscopies, $endoscopies, $custom_endoscopies, $order_by, $order, $offset);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }






    /**
     *
     * @OA\Post(
     *   path="/api/tenant/custom/endoscopies",
     *   summary="Add Custom Endoscopy",
     *   tags={"CUSTOM_Endoscopy"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Custom Endoscopy object",
     *         @OA\JsonContent(ref="#/components/schemas/CustomEndoscopyRequest")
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
            $customEndoscopy = CustomEndoscopy::where([
                ['name', $request->name],
                ['code', $request->code]
            ])->first();
        } else {
            $customEndoscopy = CustomEndoscopy::where([
                ['name', $request->name]
            ])->first();
        }


        if ($customEndoscopy) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $customEndoscopy = new CustomEndoscopy($request->all());

        $customEndoscopy->save();

        return ResponseBuilder::success($this->toArray($customEndoscopy));
    }


    /**
     * @OA\Schema(
     *     schema="UpdateCustomEndoscopyRequest",
     *     type="object",
     *     title="update Custom Endoscopy Request",
     *     required={"name"},
     *     properties={
     *         @OA\Property(property="name", type="string")
     *     }
     * )
     * @OA\Patch(
     *   path="/api/tenant/custom/endoscopies/{id}",
     *   summary="Update Custom Endoscopy",
     *   tags={"CUSTOM_Endoscopy"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="custom Endoscopy id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update custom  Endoscopy object",
     *         @OA\JsonContent(ref="#/components/schemas/UpdateCustomEndoscopyRequest")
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
        $customEndoscopy = CustomEndoscopy::find($id);
        if (!$customEndoscopy) return ResponseBuilder::asError(404)->withMessage('Endoscopy_not_found')->build();

        $rules = [
            'name' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newEndoscopy = CustomEndoscopy::where([
            ['name', $request->name],
            ['code', $customEndoscopy->code]
        ])->first();

        if ($newEndoscopy) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $customEndoscopy->name = $request->name;
        $customEndoscopy->save();

        return ResponseBuilder::success($this->toArray($customEndoscopy));
    }
}
