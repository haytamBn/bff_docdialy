<?php

namespace App\Api\Central\V2\Controllers;

use App\FollowUpData;
use App\Models\Central\Cabinet;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class FollowUpDataController extends Controller
{
    /**
     * Create a new Controller instance.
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
     *
     * @OA\Post(
     *   path="/api/backoffice/cabinets/{id}/config/{user_id}/followupdata",
     *   summary="Add FollowUpData",
     *   tags={"FollowUpData"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="FollowUpData object",
     *         @OA\JsonContent(ref="#/components/schemas/FollowUpDataRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return Response
     */
    public function store($cabinet_id, $user_id, Request $request): Response
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = \Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $data = $tenant->run(function () use ($request, $user_id) {
        $rules = [
            'name' => 'required|string|unique:follow_up_data,name',
            'unity' => 'string',
            'linked_to' => 'numeric',
            'active' => 'boolean',
            'linked' => 'boolean'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) return ResponseBuilder::error(422, [], $v->errors()->messages());


        $followUpData = new FollowUpData();
        $followUpData->name = $request->get('name');
        $followUpData->unity = $request->get('unity');
        if ($request->exists('active')) $followUpData->active = $request->get('active');
        if ($request->exists('linked')) $followUpData->linked = $request->get('linked');
        if ($request->exists('linked_to')) $followUpData->linked_to = $request->get('linked_to');


        if ($followUpData->save()) {
            $data=FollowUpData::find($followUpData->id);
            return ResponseBuilder::success($this->toArray($data));
        }
        return ResponseBuilder::error(422, [], $v->errors()->messages());
        });
        return $data;
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{id}/config/{user_id}/followupdata",
     *   summary="Get a list of all FollowUpData",
     *   tags={"FollowUpData"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function index($cabinet_id, $user_id, Request $request): Response
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = \Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $data = $tenant->run(function () use ($request, $user_id) {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $allFollowUpData = FollowUpData::orderBy($order_by, $order);
        $listFollowUpData = [];

        if ($request->has('keyword')) {
            $allFollowUpData = $allFollowUpData->where(
                DB::raw("CONCAT(name, ' ', price)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        foreach ($allFollowUpData->get() as $followUpData) {
            $listFollowUpData[] = $this->toArray($followUpData);
        }

        $allFollowUpData = $this->paginate($listFollowUpData, $offset, $page);
        $data = array_merge($allFollowUpData->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
        });
        return $data;
    }

    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/cabinets/{id}/config/{data_id}/followupdata",
     *   summary="Update FollowUpData",
     *   tags={"FollowUpData"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="FollowUpData id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="FollowUpData object",
     *         @OA\JsonContent(ref="#/components/schemas/FollowUpDataRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @param $id
     * @return Response
     */
    public function update($cabinet_id, $id, Request $request): Response
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = \Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $data = $tenant->run(function () use ($request, $id) {
        $followUpData = FollowUpData::find($id);
        if (!$followUpData) return ResponseBuilder::asError(404)->withMessage('FollowUpData not found')->build();

        $rules = [
            'unity' => 'string',
            'active' => 'boolean'
        ];

        if ($followUpData->name !== $request->name) {
            $rules['name'] = 'string|unique:follow_up_data,name';
        }


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) return ResponseBuilder::error(422, [], $v->errors()->messages());

        $followUpData->update($request->all());
        if($followUpData->save()){
            return ResponseBuilder::success($this->toArray($followUpData));

        }
        return ResponseBuilder::asError(404)->withMessage('FollowUpData not found')->build();
    });
    return $data;
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/cabinets/{id}/config/{data_id}/followupdata",
     *   summary="Delete an FollowUpData",
     *   tags={"FollowUpData"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="FollowUpData id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function delete($cabinet_id, $id)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = \Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }

        $data = $tenant->run(function () use ($id) {
        $followUpData = FollowUpData::find($id);
        if (!$followUpData) return ResponseBuilder::asError(404)->withMessage('FollowUpData not found')->build();

        $followUpData->delete();

        return ResponseBuilder::success();
        });
        return $data;
    }

    /**
     * Transform the resource into an array.
     *
     * @param FollowUpData $followUpData
     * @return array
     */
    public function toArray(FollowUpData $followUpData)
    {
        $linked_to = $followUpData->linked_to ?? null;
        $linked_to_array = null;
        if ($linked_to) {
            $linked_to_object = FollowUpData::find($linked_to);
            if ($linked_to_object) {
                $linked_to_array = $this->toArray($linked_to_object);
            }
        }
        return [
            'id' => $followUpData->id,
            'name' => $followUpData->name,
            'unity' => $followUpData->unity,
            'active' => $followUpData->active,
            'isSystem' => $followUpData->isSystem,
            'linked' => $followUpData->linked,
            'linked_to' => $linked_to_array
        ];
    }
}