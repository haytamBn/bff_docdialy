<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\SubscriptionPack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class SubscriptionPackController extends Controller
{

    /**
     * Create a new SubscriptionPackController instance.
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
    public function toArray(SubscriptionPack $subscriptionPack)
    {
        return [
            'id' => $subscriptionPack->id,
            'cabinet_id' => $subscriptionPack->cabinet_id,
            'subscription_id' => $subscriptionPack->subscription_id,
            'pack_id' => $subscriptionPack->pack_id,
            'start_date' => $subscriptionPack->start_date,
            'end_date' => $subscriptionPack->end_date,
            'unit' => $subscriptionPack->unit,
            'pack_limit' => $subscriptionPack->pack_limit,
            'price' => $subscriptionPack->price,
            'isActive' => $subscriptionPack->isActive
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/subscription_packs",
     *   tags={"BACKOFFICE"},
     *   summary="Get subscriptionPacks",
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
        $isActive = $request->get('isActive', false);
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $subscriptionPacks = SubscriptionPack::where('isActive', $isActive);

        if ($request->has('keyword')) {
          $subscriptionPacks = $subscriptionPacks->where(
            DB::raw("CONCAT(price, ' ')"), 'ILIKE', "%".$request->keyword."%"
          );
        }

        $subscriptionPacks = $subscriptionPacks->orderBy($order_by, $order)->paginate($offset);
        $data = array_merge($subscriptionPacks->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }


    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/subscription_packs",
     *   summary="Add subscriptionPack",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="subscriptionPack object",
     *         @OA\JsonContent(ref="#/components/schemas/SubscriptionPackRequest")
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
            'cabinet_id' => 'required|string',
            'subscription_id' => 'required|string',
            'pack_id' => 'required|string',
            'start_date' => 'numeric',
            'end_date' => 'numeric',
            'unit' => 'required|numeric|min:0',
            'pack_limit' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'isActive' => 'required|numeric',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $subscriptionPack = new SubscriptionPack($request->all());

        $subscriptionPack->save();

        return ResponseBuilder::success($this->toArray($subscriptionPack));
    }


    /**
     *
     * @OA\Patch(
     *   path="/api/backoffice/subscription_packs/{id}",
     *   summary="Update SubscriptionPack",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="subscriptionPack id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update subscriptionPack object",
     *         @OA\JsonContent(ref="#/components/schemas/SubscriptionPackRequest")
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
            'cabinet_id' => 'required|string',
            'subscription_id' => 'required|string',
            'pack_id' => 'required|string',
            'start_date' => 'numeric',
            'end_date' => 'numeric',
            'unit' => 'required|numeric',
            'pack_limit' => 'required|numeric|min:1',
            'price' => 'required|numeric|min:0',
            'isActive' => 'required|numeric',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $subscriptionPack = SubscriptionPack::find($id);
        if(!$subscriptionPack) return ResponseBuilder::asError(404)->withMessage('subscriptionPack not found')->build();

        $subscriptionPack->update($request->all());
        $subscriptionPack->save();

        return ResponseBuilder::success($this->toArray($subscriptionPack));
    }



    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/subscription_packs/{id}/activate",
     *   summary="Activate/Desactivate a subscriptionPack",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="subscriptionPack id"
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
    public function activate(Request $request, $id) {
        $subscriptionPack = SubscriptionPack::find($id);
        if(!$subscriptionPack) return ResponseBuilder::asError(404)->withMessage('subscriptionPack not found')->build();

        if (!$request->exists('active') or (!is_bool($request->active) and !is_int($request->active))) {
            return ResponseBuilder::asError(422)->withMessage('Active param isn\'t provided or isn\'t boolean')->build();
        }

        if($subscriptionPack->active != $request->active) {
            $subscriptionPack->active = $request->active;
            $subscriptionPack->save();
        }
        return ResponseBuilder::success($this->toArray($subscriptionPack));
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/subscription_packs/{id}",
     *   summary="Delete a subscriptionPack",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="subscriptionPack id"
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
        $subscriptionPack = SubscriptionPack::find($id);
        if(!$subscriptionPack) return ResponseBuilder::asError(404)->withMessage('SubscriptionPack not found')->build();

        $subscriptionPack->delete();

        return ResponseBuilder::success();
    }
}

