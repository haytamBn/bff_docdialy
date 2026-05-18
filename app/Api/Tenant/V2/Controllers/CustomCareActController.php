<?php

namespace App\Api\Tenant\V2\Controllers;

use App\CustomCareAct;
use App\Http\Controllers\Controller;
use App\Models\Central\CareAct;
use App\UserSpecialities;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CustomCareActController extends Controller
{
    /**
     * Create a new CareActController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:setting-list|setting-create|setting-edit|setting-delete', ['only' => ['list', 'store']]);
        $this->middleware('permission:setting-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:setting-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:setting-delete', ['only' => ['destroy']]);
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(CustomCareAct $careAct)
    {
        return [
            'id' => $careAct->id,
            'name' => $careAct->name,
            'code' => $careAct->code,
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/custom/care-acts",
     *   tags={"CUSTOM_CARE_ACTS"},
     *   summary="Get Custom Care Acts",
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
        //$customCareActs = CustomCareAct::orderBy($order_by, $order);
        $user=Auth::user();
        $specialities_ids=UserSpecialities::where('doctor_id',$user->id)->pluck('speciality_id');
        $careActs = CareAct::whereIn('speciality_id',$specialities_ids)->orderBy($order_by, $order);

        if ($request->has('keyword')) {
            /*$customCareActs = $customCareActs->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                $request->keyword . "%"
            );*/

            $careActs = $careActs->where(
                DB::raw("CONCAT(name, ' ', code)"),
                'ILIKE',
                $request->keyword . "%"
            );
        }

        //$customCareActs = $customCareActs->get()->toArray();
        $careActs = $careActs->get()->toArray();

        foreach($careActs as $key => $careAct) {
            $careActs[$key]['id_order']  = $careAct['id']."-central";
            $careActs[$key]['source']  = 'central';
        }
        /*foreach($customCareActs as $key => $customCareAct) {
            $customCareActs[$key]['id_order']  = $customCareAct['id']."-tenant";
            $customCareActs[$key]['source']  = 'tenant';
        }*/

        //$allCareActs = array_merge($customCareActs, $careActs);

        //$allCareActs = $this->paginate($allCareActs, $offset, $page);
        $allCareActs = $this->paginate($careActs, $offset, $page);
        $data = array_merge($allCareActs->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/custom/care-acts",
     *   summary="Add Custom Care Acts",
     *   tags={"CUSTOM_CARE_ACTS"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Custom Care acts object",
     *         @OA\JsonContent(ref="#/components/schemas/CustomCareActRequest")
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
            $customCareActs = CustomCareAct::where([
                ['name', $request->name],
                ['code', $request->code]
            ])->first();
        } else {
            $customCareActs = CustomCareAct::where([
                ['name', $request->name]
            ])->first();
        }


        if ($customCareActs) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $customCareActs = new CustomCareAct($request->all());

        $customCareActs->save();

        return ResponseBuilder::success($this->toArray($customCareActs));
    }


    /**
     * @OA\Schema(
     *     schema="UpdateCustomCareActRequest",
     *     type="object",
     *     title="update Custom Care Act Request",
     *     required={"name"},
     *     properties={
     *         @OA\Property(property="name", type="string")
     *     }
     * )
     * @OA\Patch(
     *   path="/api/tenant/custom/care-acts/{id}",
     *   summary="Update Custom Care Acts",
     *   tags={"CUSTOM_CARE_ACTS"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="custom care acts id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update custom care acts object",
     *         @OA\JsonContent(ref="#/components/schemas/UpdateCustomCareActRequest")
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
        $customCareAct = CustomCareAct::find($id);
        if (!$customCareAct) return ResponseBuilder::asError(404)->withMessage('custom_care_act_not_found')->build();

        $rules = [
            'name' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newCustomCareAct = CustomCareAct::where([
            ['name', $request->name],
            ['code', $customCareAct->code]
        ])->first();

        if ($newCustomCareAct) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $customCareAct->name = $request->name;
        $customCareAct->save();

        return ResponseBuilder::success($this->toArray($customCareAct));
    }
}
