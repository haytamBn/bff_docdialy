<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralPatientPack;
use App\Models\Central\CentralPatientPackUsage;
use App\Models\Central\PackObject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class CentralPatientPackController extends Controller
{
    /**
     * Create a new CentralPatientPackController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:subscriptions-list|subscriptions-create|subscriptions-edit|subscriptions-delete',
            ['only' => ['getPackObjects', 'index', 'store']]);
        $this->middleware('permission:subscriptions-create', ['only' => ['create', 'store', 'import', 'export']]);
        $this->middleware('permission:subscriptions-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:subscriptions-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/patients/pack-objects",
     *   tags={"BACKOFFICE"},
     *   summary="Get pack objects of central patients",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function getPackObjects(Request $request): Response
    {
        $pack_objects = PackObject::query()
            ->where('object', 'STORAGE')
            ->get();

        return ResponseBuilder::success($pack_objects->toArray());

    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/patients/packs",
     *   tags={"BACKOFFICE"},
     *   summary="Get active central patient packs",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function index(Request $request): Response
    {
        $all = $request->get('all', false);

        $central_patient_packs = CentralPatientPack::query();
        if (!$all) {
            $central_patient_packs->where('is_active', 1)
                ->where('is_customized', 0);
        }

        return ResponseBuilder::success($central_patient_packs->get()->toArray());

    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/patients/packs",
     *   summary="Add central pack",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="pack object",
     *         @OA\JsonContent(ref="#/components/schemas/CentralPatientPackRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function store(Request $request): Response
    {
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

        $data = $request->only([
            'name', 'unit', 'price', 'pack_object_id', 'pack_limit', 'duration'
        ]);
        $central_patient_pack = CentralPatientPack::create($data);

        return ResponseBuilder::success($central_patient_pack->toArray());
    }


    /**
     *
     * @OA\Patch(
     *   path="/api/backoffice/patients/packs/{id}",
     *   summary="Update central patient pack",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="central patient pack id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="update pack object",
     *         @OA\JsonContent(ref="#/components/schemas/CentralPatientPackRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=422, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function update(Request $request, $id): Response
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

        $central_patient_pack = CentralPatientPack::find($id);
        if (!$central_patient_pack) {
            return ResponseBuilder::asError(404)->withMessage('pack_not_found')->build();
        }

        $data = $request->only([
            'name', 'unit', 'price', 'pack_object_id', 'pack_limit', 'duration'
        ]);
        $central_patient_pack->update($data);

        return ResponseBuilder::success($central_patient_pack->toArray());
    }


    /**
     *
     * @OA\Put(
     *   path="/api/backoffice/patients/packs/{id}/activate",
     *   summary="Activate/Desactivate a central patient pack",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="central patient pack id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function activate(Request $request, $id): Response
    {
        $central_patient_pack = CentralPatientPack::find($id);
        if (!$central_patient_pack) {
            return ResponseBuilder::asError(404)->withMessage('pack_not_found')->build();
        }

        if ($central_patient_pack->is_active) {
            $central_patient_pack->toggleActivate(false);
            return ResponseBuilder::asSuccess(200)->withMessage('pack_has_been_deactivated_successfully')->build();
        }

        $central_patient_pack->toggleActivate(true);
        return ResponseBuilder::asSuccess(200)->withMessage('pack_has_been_activated_successfully')->build();
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/backoffice/patients/packs/{id}",
     *   summary="Delete a central patient pack",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="central patient pack id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function delete($id): Response
    {
        $central_patient_pack = CentralPatientPack::find($id);
        if (!$central_patient_pack) {
            return ResponseBuilder::asError(404)->withMessage('pack_not_found')->build();
        }

        if (CentralPatientPackUsage::where('central_patient_pack_id', $central_patient_pack->id)->exists()) {
            return ResponseBuilder::asError(403)->withMessage('central_patient_pack_currently_in_use')->build();
        }

        $central_patient_pack->delete();

        return ResponseBuilder::success();
    }
}
