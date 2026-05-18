<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class SubscriptionController extends Controller
{

    /**
     * Create a new SubscriptionController instance.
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
    public function toArray(Subscription $subscription)
    {
        return [
            'id' => $subscription->id,
            'offer_id' => $subscription->offer_id,
            'cabinet_id' => $subscription->cabinet_id,
            'start_date' => $subscription->start_date,
            'end_date' => $subscription->end_date,
            'price' => $subscription->price,
            'nbr_patients' => $subscription->nbr_patients,
            'nbr_minutes_teleconsultation' => $subscription->nbr_minutes_teleconsultation,
            'nbr_users' => $subscription->nbr_users,
            'nbr_sms' => $subscription->nbr_sms,
            'storage_size' => $subscription->storage_size,
            'isActive' => $subscription->isActive
        ];
    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/subscriptions",
     *   tags={"BACKOFFICE"},
     *   summary="Get subscriptions",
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
        $subscriptions = Subscription::where('isActive', $isActive);

        if ($request->has('keyword')) {
          $subscriptions = $subscriptions->where(
            DB::raw("CONCAT(price, ' ')"), 'ILIKE', "%".$request->keyword."%"
          );
        }

        $subscriptions = $subscriptions->orderBy($order_by, $order)->paginate($offset);
        $data = array_merge($subscriptions->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }


    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/subscriptions",
     *   summary="Add subscription",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="subscription object",
     *         @OA\JsonContent(ref="#/components/schemas/SubscriptionRequest")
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
            'offer_id' => 'required|string',
            'cabinet_id' => 'required|string',
            'price' => 'required|numeric|min:0',
            'start_date' => 'numeric',
            'end_date' => 'numeric',
            'nbr_patients' => 'required|numeric|min:1',
            'nbr_minutes_teleconsultation' => 'required|numeric|min:0',
            'nbr_users' => 'required|numeric|min:0',
            'nbr_sms' => 'numeric|min:0',
            'storage_size' => 'required|numeric|min:0',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $subscription = new Subscription($request->all());

        $subscription->save();

        return ResponseBuilder::success($this->toArray($subscription));
    }


    /**
     *
     * @OA\Patch(
     *   path="/api/backoffice/subscriptions/{id}",
     *   summary="Update Subscription",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="subscription id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update subscription object",
     *         @OA\JsonContent(ref="#/components/schemas/SubscriptionRequest")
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
            'offer_id' => 'required|string',
            'price' => 'required|numeric|min:0',
            'start_date' => 'numeric',
            'end_date' => 'numeric',
            'nbr_patients' => 'required|numeric|min:1',
            'nbr_minutes_teleconsultation' => 'required|numeric|min:0',
            'nbr_users' => 'required|numeric|min:0',
            'nbr_sms' => 'numeric|min:0',
            'storage_size' => 'required|numeric|min:0',
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $subscription = Subscription::find($id);
        if(!$subscription) return ResponseBuilder::asError(404)->withMessage('subscription not found')->build();

        $subscription->update($request->all());
        $subscription->save();

        return ResponseBuilder::success($this->toArray($subscription));
    }



    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/subscriptions/{id}/activate",
     *   summary="Activate/Desactivate a subscription",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="subscription id"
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
        $subscription = Subscription::find($id);
        if(!$subscription) return ResponseBuilder::asError(404)->withMessage('subscription not found')->build();

        if (!$request->exists('active') or (!is_bool($request->active) and !is_int($request->active))) {
            return ResponseBuilder::asError(422)->withMessage('Active param isn\'t provided or isn\'t boolean')->build();
        }

        if($subscription->active != $request->active) {
            $subscription->active = $request->active;
            $subscription->save();
        }
        return ResponseBuilder::success($this->toArray($subscription));
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/subscriptions/{id}",
     *   summary="Delete a subscription",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="subscription id"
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
        $subscription = Subscription::find($id);
        if(!$subscription) return ResponseBuilder::asError(404)->withMessage('Subscription not found')->build();

        $subscription->delete();

        return ResponseBuilder::success();
    }
}

