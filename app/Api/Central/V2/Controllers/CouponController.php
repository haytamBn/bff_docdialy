<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Coupon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CouponController extends Controller
{

    /**
     * Create a new InvoiceController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:subscriptions-list|subscriptions-create|subscriptions-edit|subscriptions-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:subscriptions-create', ['only' => ['create', 'store', 'import', 'export']]);
        $this->middleware('permission:subscriptions-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:subscriptions-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/coupon",
     *   summary="Add Coupn",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Coupon object",
     *         @OA\JsonContent(ref="#/components/schemas/CouponRequest")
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
            'code' => 'required',
            'type' => 'required|in:percentage,amount',
            'value' => ['required', function ($attribute, $value, $fail) use ($request) {
                if ($request->type == "percentage" && $value > 100) {
                    $fail(':attribute is a percentage, it shouldn\'t be above 100%');
                }
            }],
            'limit' => 'required|integer|min:1',
//            'counter' => 'required',
            'start_date' => 'required',
            'end_date' => 'required',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $request->merge([
            'start_date' => $request->start_date,
            'end_date' => $request->end_date
        ]);
        $coupon = new Coupon($request->all());

        if ($coupon->save()) {
            return ResponseBuilder::success($this->toArray($coupon));
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Coupon $coupon)
    {


        return [
            'id' => $coupon->id,
            'code' => $coupon->code,
            'type' => $coupon->type,
            'value' => $coupon->value,
            'limit' => $coupon->limit,
            'counter' => $coupon->counter,
            'active' => $coupon->active,
            'start_date' => $coupon->start_date,
            'end_date' => $coupon->end_date,
            'description' => $coupon->description,
            'affected_cabinets' => $coupon->getAffectedCabinets(),
        ];
    }

    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/coupon/{id}",
     *   summary="Modify Coupon",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Coupon id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Coupon object",
     *         @OA\JsonContent(ref="#/components/schemas/CouponRequest")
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
        $coupon = Coupon::find($id);
        if (!$coupon) return ResponseBuilder::asError(404)->withMessage('Coupon not found')->build();

        $rules = [
            'type' => 'in:percentage,amount',
            'value' => [function ($attribute, $value, $fail) use ($request, $coupon) {
                if (((!$request->exists('type') && $coupon->type == "percentage") || $request->get('type') == "percentage") && $value > 100) {
                    $fail(':attribute is a percentage, it shouldn\'t be above 100%');
                }
            }],
            'limit' => 'integer|min:1',
            'description' => 'string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $request->merge([
            'start_date' => $request->start_date,
            'end_date' => $request->end_date
        ]);

        if ($coupon->update($request->except('code'))) {
            return ResponseBuilder::success($this->toArray($coupon));
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/coupon/{id}",
     *   summary="Get Coupon",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Coupon id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function get($id)
    {
        $coupon = Coupon::find($id);
        if (!$coupon) return ResponseBuilder::asError(404)->withMessage('Coupon not found')->build();

        return ResponseBuilder::success($this->toArray($coupon));
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/coupon/{id}",
     *   summary="Delete Coupon",
     *   tags={"BACKOFFICE"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Coupon id"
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
    public function destroy(Request $request, $id)
    {
        $coupon = Coupon::find($id);
        if (!$coupon) return ResponseBuilder::asError(404)->withMessage('Coupon not found')->build();


        // if ($coupon->delete()) {
        return ResponseBuilder::success();
        // } else {
        // return ResponseBuilder::error(500);
        // }
    }

    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/coupons/{id}/activate",
     *   summary="Activate/Desactivate a coupon",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="coupon id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Integer $id
     */
    public function activate($id)
    {
        $coupon = Coupon::find($id);
        if (!$coupon) return ResponseBuilder::asError(404)->withMessage('coupon_not_found')->build();

        if ($coupon->active) {
            $coupon->toggleActivate(false);
            return ResponseBuilder::asSuccess(200)->withMessage('coupon_deactivated_successfully')->build();
        } else {
            $coupon->toggleActivate(true);
            return ResponseBuilder::asSuccess(200)->withMessage('coupon_activated_successfully')->build();
        }

    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/coupon",
     *   summary="Get a list of all coupons",
     *   tags={"BACKOFFICE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function list(Request $request)
    {
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $coupons = Coupon::with(['billHistories', 'invoices']);

        if ($request->has('keyword')) {
            $coupons = $coupons->where(
                'code',
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        $listCoupons = $coupons->paginate($offset, ['*'], 'page', $page);
        foreach ($listCoupons as $key => $coupon) {
            $listCoupons[$key] = $this->toArray($coupon);
        }

        $data = array_merge($listCoupons->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::success($data);
    }
}
