<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Allowance;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class AllowanceController extends Controller
{
    /**
     * Create a new Controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:setting-list|setting-create|setting-edit|setting-delete', ['only' => ['store']]);
        $this->middleware('permission:setting-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:setting-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:setting-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/allowance",
     *   summary="Add Allowance",
     *   tags={"ALLOWANCE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Allowance object",
     *         @OA\JsonContent(ref="#/components/schemas/AllowanceRequest")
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
            'name' => 'required|string|unique:allowances,name,NULL,id,deleted_at,NULL',
            'price' => 'required|numeric|min:0',
            'active' => 'boolean'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) return ResponseBuilder::error(422, [], $v->errors()->messages());


        $allowance = new Allowance();
        $allowance->name = $request->get('name');
        $allowance->price = round($request->get('price'), 2);
        if ($request->exists('active')) $allowance->active = $request->get('active');

        $allowance->save();

        return ResponseBuilder::success($this->toArray($allowance));
    }

    /**
     * Transform the resource into an array.
     *
     * @param Allowance $allowance
     * @return array
     */
    public function toArray(Allowance $allowance)
    {
        return [
            'id' => $allowance->id,
            'name' => $allowance->name,
            'price' => $allowance->price,
            'active' => $allowance->active,
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/allowance",
     *   summary="Get a list of all Allowances",
     *   tags={"ALLOWANCE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function list(Request $request)
    {

        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $allowances = Allowance::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $allowances = $allowances->where(
                DB::raw("CONCAT(name, ' ', price)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $listAllowances = $allowances->paginate($offset, ['*'], 'page', $page);
        foreach ($listAllowances as $key => $allowance) {
            $listAllowances[$key] = $this->toArray($allowance);
        }

        $data = array_merge($listAllowances->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/allowance/{id}",
     *   summary="Update Allowance",
     *   tags={"ALLOWANCE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Allowance id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Allowance object",
     *         @OA\JsonContent(ref="#/components/schemas/AllowanceRequest")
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
        $allowance = Allowance::find($id);
        if (!$allowance) return ResponseBuilder::asError(404)->withMessage('Allowance not found')->build();

        $rules = [
            'price' => 'numeric',
            'active' => 'boolean'
        ];

        if ($allowance->name <> $request->name) {
            $rules['name'] = 'string|unique:allowances,name,' . $id . ',id,deleted_at,NULL';
        }


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) return ResponseBuilder::error(422, [], $v->errors()->messages());

        $allowance->update($request->all());


        $allowance->save();

        return ResponseBuilder::success($this->toArray($allowance));
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/allowance/{id}/activate",
     *   summary="Activate/Desactivate an allowance",
     *   tags={"ALLOWANCE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Allowance id"
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="Activate(true) or desactivate(false)",
     *         required=true,
     *         @OA\Property(property="active", type="boolean")
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function activate(Request $request, $id)
    {
        $allowance = Allowance::find($id);
        if (!$allowance) return ResponseBuilder::asError(404)->withMessage('Allowance not found')->build();

        if (!$request->exists('active') or (!is_bool($request->active) and !is_int($request->active))) {
            return ResponseBuilder::asError(422)->withMessage('Active param isn\'t provided or isn\'t boolean')->build();
        }

        if ($allowance->active != $request->active) {
            $allowance->active = $request->active;
            $allowance->save();
        }
        return ResponseBuilder::success($this->toArray($allowance));
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenant/allowance/{id}",
     *   summary="Delete an allowance",
     *   tags={"ALLOWANCE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Allowance id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function delete($id)
    {
        $allowance = Allowance::find($id);
        if (!$allowance) return ResponseBuilder::asError(404)->withMessage('Allowance not found')->build();

        $allowance->delete();

        return ResponseBuilder::success();
    }
}
