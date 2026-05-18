<?php

namespace App\Api\Tenant\V2\Controllers;

use App\CustomAnapath;
use App\Http\Controllers\Controller;
use App\Models\Central\Anapath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CustomAnapathController extends Controller
{

    /**
     * Create a new AnapathController instance.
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
    public function toArray($enapath)
    {
        return [
            'id' => $enapath->id,
            'name' => $enapath->name,
            'code' => $enapath->code,
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/custom/anapaths",
     *   tags={"CUSTOM_Anapath"},
     *   summary="Get Custom Anapaths",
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
        $customAnapaths = CustomAnapath::orderBy($order_by, $order);
        $anapaths = Anapath::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $customAnapaths = $customAnapaths->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                $request->keyword . "%"
            );

            $anapaths = $anapaths->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                $request->keyword . "%"
            );
        }

        $custom_anapaths = $customAnapaths->paginate($offset, ['*'], 'page', $page);
        $anapaths = $anapaths->paginate($offset, ['*'], 'page', $page);

        $listCustomAnapaths = [];
        $listAnapaths = [];

        foreach($anapaths as $key => $anapath) {
            $listAnapaths[$key] = $this->toArray($anapath);
            $listAnapaths[$key]['id_order']  = $anapath['id']."-central";
            $listAnapaths[$key]['source']  = 'central';
        }
        foreach($custom_anapaths as $key => $custom_anapath) {
            $listCustomAnapaths[$key] = $this->toArray($custom_anapath);
            $listCustomAnapaths[$key]['id_order']  = $custom_anapath['id']."-tenant";
            $listCustomAnapaths[$key]['source']  = 'tenant';
        }

        $allAnapaths = array_merge($listCustomAnapaths, $listAnapaths);
        $data = $this->arrayToPaginate($allAnapaths, $anapaths, $custom_anapaths, $order_by, $order, $offset);
        return ResponseBuilder::asSuccess()->withData($data)->build();
    }






    /**
     *
     * @OA\Post(
     *   path="/api/tenant/custom/anapaths",
     *   summary="Add Custom Anapath",
     *   tags={"CUSTOM_Anapath"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Custom Anapath object",
     *         @OA\JsonContent(ref="#/components/schemas/CustomAnapathRequest")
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
            $customAnapath = CustomAnapath::where([
                ['name', $request->name],
                ['code', $request->code]
            ])->first();
        } else {
            $customAnapath = CustomAnapath::where([
                ['name', $request->name]
            ])->first();
        }


        if ($customAnapath) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $customAnapath = new CustomAnapath($request->all());

        $customAnapath->save();

        return ResponseBuilder::success($this->toArray($customAnapath));
    }


    /**
     * @OA\Schema(
     *     schema="UpdateCustomAnapathRequest",
     *     type="object",
     *     title="update Custom Anapath Request",
     *     required={"name"},
     *     properties={
     *         @OA\Property(property="name", type="string")
     *     }
     * )
     * @OA\Patch(
     *   path="/api/tenant/custom/anapaths/{id}",
     *   summary="Update Custom Anapath",
     *   tags={"CUSTOM_Anapath"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="custom Anapath id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update custom  Anapath object",
     *         @OA\JsonContent(ref="#/components/schemas/UpdateCustomAnapathRequest")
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
        $customAnapath = CustomAnapath::find($id);
        if (!$customAnapath) return ResponseBuilder::asError(404)->withMessage('Anapath_not_found')->build();

        $rules = [
            'name' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newAnapath = CustomAnapath::where([
            ['name', $request->name],
            ['code', $customAnapath->code]
        ])->first();

        if ($newAnapath) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $customAnapath->name = $request->name;
        $customAnapath->save();

        return ResponseBuilder::success($this->toArray($customAnapath));
    }
}
