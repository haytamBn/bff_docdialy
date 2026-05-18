<?php

namespace App\Api\Central\V2\Controllers;


use App\ConfigCustomCareAct;
use App\User;
use App\Http\Controllers\Controller;
use App\Models\Central\CareAct;
use App\Models\Central\Cabinet;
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
        $this->middleware('permission:cabinets-list|cabinets-create|cabinets-edit|cabinets-delete', ['only' => ['list', 'store']]);
        $this->middleware('permission:cabinets-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:cabinets-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:cabinets-delete', ['only' => ['destroy']]);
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
     * Get CareTraitments for a specific doctor in a cabinet
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{cabinet_id}/config/cars-acts/{user_id}",
     *   summary="Get CareTraitments configuration",
     *   tags={"CareTraitments", "Settings"},
     *   security={{"bearerAuth":{}}},
     *
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Parameter(
     *     name="user_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the doctor",
     *     @OA\Schema(type="integer")
     *   ),
     *
     *   @OA\Response(response=200, description="Successful operation"),
     *   @OA\Response(response=401, description="Not a doctor or unauthorized"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Cabinet or user not found")
     * )
     */    
    public function index(Request $request, $cabinet_id, $user_id)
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
                $order_by = $request->query('order_by', 'created_at');
                $order = $request->query('order', 'asc');
                $page = $request->query('page', 1);

                $user = User::find($user_id);
                if (!$user) {
                    return ResponseBuilder::asError(404)->withMessage('user_not_found')->build();
                }
            $configCareActs = ConfigCustomCareAct::where('doctor_id', $user->id)->orderBy($order_by, $order);

            $listConfigCareActs = $configCareActs->paginate($offset, ['*'], 'page', $page);
            foreach ($listConfigCareActs as $key => $configCareActs) {
                $listConfigCareActs[$key] = $configCareActs->toArray();
            }
            $data = array_merge($listConfigCareActs->toArray(), ['order_by' => $order_by, 'order' => $order]);

            return ResponseBuilder::asSuccess()->withData($data)->build();
                
            });

            return $data;
        }
    /**
     * Post CareTraitments for a specific doctor in a cabinet
     *
     * @OA\Post(
     *   path="/api/backoffice/cabinets/{cabinet_id}/config/cars-acts",
     *   summary="Get CareTraitments configuration",
     *   tags={"CareTraitments", "Settings"},
     *   security={{"bearerAuth":{}}},
     *
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *
     *   @OA\Response(response=200, description="Successful operation"),
     *   @OA\Response(response=401, description="Not a doctor or unauthorized"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Cabinet or user not found")
     * )
     */  

public function storeCareTraitments($cabinet_id, Request $request)
{
    $cabinet = Cabinet::find($cabinet_id);
    if (!$cabinet) {
        return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
    }

    $tenant = \Tenancy::find($cabinet->tenant_id);
    if (!$tenant) {
        return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
    }

    $data = $tenant->run(function () use ($request) {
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


    });

    return $data;
}
    /**
     * Delete CareTraitments for a specific doctor in a cabinet
     *
     * @OA\Delete(
     *   path="/api/backoffice/cabinets/{cabinet_id}/config/cars-acts/{id_care_acts}",
     *   summary="Get CareTraitments configuration",
     *   tags={"CareTraitments", "Settings"},
     *   security={{"bearerAuth":{}}},
     *
     *   @OA\Parameter(
     *     name="cabinet_id",
     *     in="path",
     *     required=true,
     *     description="The ID of the cabinet",
     *     @OA\Schema(type="integer")
     *   ),
     *
     *   @OA\Response(response=200, description="Successful operation"),
     *   @OA\Response(response=401, description="Not a doctor or unauthorized"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Cabinet or user not found")
     * )
     */  

    public function Delete($cabinet_id, $id)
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
                    $configCustomCareAct = ConfigCustomCareAct::find($id);
                        if (!$configCustomCareAct) return ResponseBuilder::asError(404)->withMessage('ConfigCareAct_not_found')->build();

                        $configCustomCareAct->delete();

                        return ResponseBuilder::success();
                    
                });

                return $data;
            }
}