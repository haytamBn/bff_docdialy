<?php

namespace App\Api\Tenant\V2\Controllers;

use App\ConfigCustomCareAct;
use App\CustomCareAct;
use App\Http\Controllers\Controller;
use App\Models\Central\CareAct;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class ConfigCareActController extends Controller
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
     *
     * @OA\Get(
     *   path="/api/tenant/config/care-acts/{id}",
     *   tags={"CONFIG_CARE_ACTS"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="doctor id"
     *     ),
     *   summary="Get config Custom Care Acts",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function index($id, Request $request)
    {
        $user = User::find($id);
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'asc');
        $page = $request->query('page', 1);
        $configCareActs = ConfigCustomCareAct::where('doctor_id', $user->id)->orderBy($order_by, $order);

        $listConfigCareActs = $configCareActs->paginate($offset, ['*'], 'page', $page);
        foreach ($listConfigCareActs as $key => $configCareActs) {
            $listConfigCareActs[$key] = $configCareActs->toArray();
        }
        $data = array_merge($listConfigCareActs->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/config/care-acts",
     *   summary="Add Config Care Acts",
     *   tags={"CONFIG_CARE_ACTS"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="ConfigCare acts object",
     *         @OA\JsonContent(ref="#/components/schemas/ConfigCareActRequest")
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
        $user = User::find($request->doctor_id);
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $rules = [
            'doctor_id' => 'required|string|exists:users,id',
            'data.*.care_act_id' => 'required',
            'data.*.source' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $data = [];
        $errors = [];
        $existing_ids = [];
        foreach ($request->data as $rdata) {
            $doctor = User::find($request->doctor_id);
            if ($rdata['source'] == 'tenant') {
                $care_act = CustomCareAct::find($rdata['care_act_id']);
            } else {
                $care_act = CareAct::find($rdata['care_act_id']);
            }

            if (!$care_act) {
                $errors['care_act'] = 'care_act_' . $rdata['care_act_id'] . '_not_found';
                continue;
            }
            if (!$doctor) {
                $errors['doctor'] = 'doctor_' . $request->doctor_id . '_not_found';
                continue;
            }
            if (!$doctor->isDoctor) {
                $errors['doctor'] = 'doctor_' . $request->doctor_id . '_is_not_doctor';
                continue;
            }

            $configCustomCareActs = ConfigCustomCareAct::where([
                ['care_act_id', $rdata['care_act_id']],
                ['doctor_id', $request->doctor_id],
                ['source', $rdata['source']]
            ])->first();

            if (!$configCustomCareActs) {
                $rdata['doctor_id'] = $request->doctor_id;
                $data[] = $rdata;
            } else {
                $existing_ids[] = $configCustomCareActs->id;
            }
        }

        if ($request->doctor_id) {
            $deleteAllRows = ConfigCustomCareAct::where('doctor_id', $request->doctor_id)
                ->whereNotIn('id', $existing_ids)->get();
            foreach ($deleteAllRows as $row) {
                $row->delete();
            }
        }

        if ($data) {
            foreach ($data as $item) {
                ConfigCustomCareAct::create($item);
            }
        }

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenant/config/care-acts/{id}",
     *   summary="Delete an config care act",
     *   tags={"CONFIG_CARE_ACTS"},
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
        $configCustomCareAct = ConfigCustomCareAct::find($id);
        if (!$configCustomCareAct) return ResponseBuilder::asError(404)->withMessage('ConfigCareAct_not_found')->build();

        $configCustomCareAct->delete();

        return ResponseBuilder::success();
    }
}
