<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Pack;
use App\Models\Central\SubscriptionPack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class PackController extends Controller
{

    /**
     * Create a new MedicineController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:subscriptions-list|subscriptions-create|subscriptions-edit|subscriptions-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:subscriptions-create', ['only' => ['create', 'store','import','export']]);
        $this->middleware('permission:subscriptions-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:subscriptions-delete', ['only' => ['destroy']]);
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Pack $pack)
    {
        return [
            'id' => $pack->id,
            'name' => $pack->name,
            'unit' => $pack->unit,
            'pack_limit' => $pack->pack_limit,
            'price' => $pack->price,
            'duration' => $pack->duration,
            'active' => $pack->active,
            'pack_object_id' => $pack->pack_object_id,
            'pack_object' => $pack->packObject->name,
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/packs",
     *   tags={"BACKOFFICE"},
     *   summary="Get active packs",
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
        $packs = Pack::where('active',1)->where('customized',0)->get();
        $data = [];
        foreach ($packs as $pack) {
            $data[] = $this->toArray($pack);
        }
        return ResponseBuilder::success($data);

    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/packs/all",
     *   tags={"BACKOFFICE"},
     *   summary="Get all packs",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getAll(Request $request)
    {
        $packs = Pack::all();
        $data = [];
        foreach ($packs as $pack) {
            $data[] = $this->toArray($pack);
        }
        return ResponseBuilder::success($data);

    }



    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/packs",
     *   summary="Add pack",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="pack object",
     *         @OA\JsonContent(ref="#/components/schemas/PackRequest")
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
    public function store(Request $request) {
        $rules = [
            'name' => 'required|string',
            'unit' => 'required|string',
            'price' => 'required|numeric|min:0',
            'pack_object_id' => 'required|numeric|min:1',
            'pack_limit' => 'required|numeric|min:1',
            'duration' => 'numeric|min:1',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $pack = new Pack($request->all());

        $pack->save();

        return ResponseBuilder::success($this->toArray($pack));
    }


    /**
     *
     * @OA\Patch(
     *   path="/api/backoffice/packs/{id}",
     *   summary="Update pack",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="pack id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update pack object",
     *         @OA\JsonContent(ref="#/components/schemas/PackRequest")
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
        $rules = [
            'name' => 'string',
            'unit' => 'string',
            'price' => 'numeric|min:0',
            'pack_object_id' => 'numeric|min:1',
            'pack_limit' => 'numeric|min:1',
            'duration' => 'numeric|min:1',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $pack = Pack::find($id);
        if(!$pack) return ResponseBuilder::asError(404)->withMessage('Pack not found')->build();

        $pack->update($request->all());
        $pack->save();

        return ResponseBuilder::success($this->toArray($pack));
    }



    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/packs/{id}/activate",
     *   summary="Activate/Desactivate a pack",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="pack id"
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
    public function activate(Request $request, $id) {
        $pack = Pack::find($id);
        if(!$pack) return ResponseBuilder::asError(404)->withMessage('Pack not found')->build();

        if ($pack->active) {
            $pack->toggleActivate(false);
            return ResponseBuilder::asSuccess(200)->withMessage('pack has been deactivated successfully')->build();
        } else {
            $pack->toggleActivate(true);
            return ResponseBuilder::asSuccess(200)->withMessage('pack has been activated successfully')->build();
        }
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/packs/{id}",
     *   summary="Delete a pack",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="pack id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function delete($id) {
        $pack = Pack::find($id);
        if(!$pack) return ResponseBuilder::asError(404)->withMessage('Pack not found')->build();

        if(SubscriptionPack::where('pack_id', $pack->id)->exists()) {
            return ResponseBuilder::asError(403)->withMessage('pack_currently_in_use')->build();
        }

        $pack->delete();

        return ResponseBuilder::success();
    }
}

