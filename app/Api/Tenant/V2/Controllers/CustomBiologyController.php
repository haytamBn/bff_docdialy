<?php

namespace App\Api\Tenant\V2\Controllers;

use App\CustomBiology;
use App\Http\Controllers\Controller;
use App\Models\Central\Biology;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CustomBiologyController extends Controller
{

    /**
     * Create a new BiologyController instance.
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
    public function toArray($biology)
    {
        return [
            'id' => $biology->id,
            'name' => $biology->name,
            'code' => $biology->code,
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/custom/biologies",
     *   tags={"CUSTOM_Biology"},
     *   summary="Get Custom Biologiess",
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
        $custombiologies = CustomBiology::orderBy($order_by, $order);
        $biologies = Biology::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $custombiologies = $custombiologies->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                $request->keyword . "%"
            );

            $biologies = $biologies->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                $request->keyword . "%"
            );
        }

        $custom_biologies = $custombiologies->paginate($offset, ['*'], 'page', $page);
        $biologies = $biologies->paginate($offset, ['*'], 'page', $page);

        $listCustomBiologies = [];
        $listBiologies = [];

        foreach($biologies as $key => $biology) {
            $listBiologies[$key] = $this->toArray($biology);
            $listBiologies[$key]['id_order']  = $biology['id']."-central";
            $listBiologies[$key]['source']  = 'central';
        }
        foreach($custom_biologies as $key => $custom_biology) {
            $listCustomBiologies[$key] = $this->toArray($custom_biology);
            $listCustomBiologies[$key]['id_order']  = $custom_biology['id']."-tenant";
            $listCustomBiologies[$key]['source']  = 'tenant';
        }

        $allBiologies = array_merge($listBiologies, $listCustomBiologies);
        $data = $this->arrayToPaginate($allBiologies, $biologies, $custom_biologies, $order_by, $order, $offset);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }






    /**
     *
     * @OA\Post(
     *   path="/api/tenant/custom/biologies",
     *   summary="Add Custom Biology",
     *   tags={"CUSTOM_Biology"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Custom Biology object",
     *         @OA\JsonContent(ref="#/components/schemas/CustomBiologyRequest")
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
            $custombiology = CustomBiology::where([
                ['name', $request->name],
                ['code', $request->code]
            ])->first();
        } else {
            $custombiology = CustomBiology::where([
                ['name', $request->name]
            ])->first();
        }


        if ($custombiology) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $custombiology = new CustomBiology($request->all());

        $custombiology->save();

        return ResponseBuilder::success($this->toArray($custombiology));
    }


    /**
     * @OA\Schema(
     *     schema="UpdateCustomBiologyRequest",
     *     type="object",
     *     title="update Custom Biology Request",
     *     required={"name"},
     *     properties={
     *         @OA\Property(property="name", type="string")
     *     }
     * )
     * @OA\Patch(
     *   path="/api/tenant/custom/biologies/{id}",
     *   summary="Update Custom Biology",
     *   tags={"CUSTOM_Biology"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="custom Biology id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update custom  Biology object",
     *         @OA\JsonContent(ref="#/components/schemas/UpdateCustomBiologyRequest")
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
        $custombiology = CustomBiology::find($id);
        if (!$custombiology) return ResponseBuilder::asError(404)->withMessage('Biology_not_found')->build();

        $rules = [
            'name' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newBiology = CustomBiology::where([
            ['name', $request->name],
            ['code', $custombiology->code]
        ])->first();

        if ($newBiology) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $custombiology->name = $request->name;
        $custombiology->save();

        return ResponseBuilder::success($this->toArray($custombiology));
    }
}
