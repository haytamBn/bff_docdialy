<?php

namespace App\Api\Tenant\V2\Controllers;

use App\AppointmentType;
use App\Http\Controllers\Controller;
use App\User;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

/**
 * Class AppointmentTypeController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Type Agenda",
 *     description="API Endpoints of AppointmentTypeControllers"
 * )
 */
class AppointmentTypeController extends Controller
{


    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:setting-list|setting-create|setting-edit|setting-delete', ['only' => ['store', 'getGlobalAppointments', 'getCurrentAppointments', 'getCurrentCountStatusAppointments']]);
        $this->middleware('permission:setting-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:setting-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:setting-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/appointments/types/{id}",
     *   summary="List appointment types",
     *   tags={"Settings"},
     *  @OA\Parameter(
     *         name="offset",
     *         in="path",
     *         required=false,
     *         description="number of records per page"
     *     ),
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="doctor id"
     *     ),
     *   @OA\Parameter(
     *       name="keyword",
     *       in="path",
     *       required=false,
     *       description="search by name"
     *   ),
     *   @OA\Parameter(
     *       name="is_active",
     *       in="path",
     *       required=false,
     *       description="true or false"
     *   ),
     *   @OA\Parameter(
     *       name="isControle",
     *       in="path",
     *       required=false,
     *       description="true or false"
     *   ),
     *   @OA\Parameter(
     *       name="isRemote",
     *       in="path",
     *       required=false,
     *       description="true or false"
     *   ),
     *   @OA\Parameter(
     *       name="bookOnline",
     *       in="path",
     *       required=false,
     *       description="true or false"
     *   ),
     *   @OA\Parameter(
     *       name="isAtHome",
     *       in="path",
     *       required=false,
     *       description="true or false"
     *   ),
     *  @OA\Parameter(
     *         name="order_by",
     *         in="path",
     *         required=false,
     *         description="column to order by"
     *     ),
     *  @OA\Parameter(
     *         name="order",
     *         in="path",
     *         required=false,
     *         description="order desc or asc"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function index($id, Request $request)
    {
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');

        $user = User::find($id);
        if (!$user) {
            return ResponseBuilder::asError(401)->withMessage('doctor_not_found')->build();
        }

        $search_ids = [$id];
        $parents_ids = $user->parents->pluck('id')->toArray();

        if (!empty($parents_ids)) {
            $search_ids = array_merge($search_ids, $parents_ids);
        }

        $appointmentTypes = AppointmentType::whereIn('doctor_id', $search_ids);

        if ($request->has("isActive") && $request->filled("isActive")) {
            $appointmentTypes = $appointmentTypes->where([
                ['isActive', $request->isActive],

            ]);
        }

        if ($request->has("isRemote") && $request->filled("isRemote")) {
            $appointmentTypes = $appointmentTypes->where([
                ['isRemote', $request->isRemote],
            ]);
        }

        if ($request->has("isControle") && $request->filled("isControle")) {
            $appointmentTypes = $appointmentTypes->where([
                ['isControle', $request->isControle],
            ]);
        }

        if ($request->has("bookOnline") && $request->filled("bookOnline")) {
            $appointmentTypes = $appointmentTypes->where([
                ['bookOnline', $request->bookOnline],
            ]);
        }

        if ($request->has("isAtHome") && $request->filled("isAtHome")) {
            $appointmentTypes = $appointmentTypes->where([
                ['isAtHome', $request->isAtHome],
            ]);
        }

        if ($request->has("keyword") && $request->filled("keyword")) {
            $keyword = strtolower($request->keyword);
            $appointmentTypes = $appointmentTypes->where([
                [DB::raw('lower(name)'), 'like', '%' . $keyword . '%'],
            ]);
        }

        $appointmentTypes = $appointmentTypes->orderBy($order_by, $order)->paginate($offset);
        $data = array_merge($appointmentTypes->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(AppointmentType $appointmentType)
    {

        return [
            'id' => $appointmentType->id,
            'doctor_id' => $appointmentType->doctor_id,
            'name' => $appointmentType->name,
            'color' => $appointmentType->color,
            'price' => $appointmentType->price,
            'duration' => $appointmentType->duration,
            'isRemote' => $appointmentType->isRemote,
            'isControle' => $appointmentType->isControle,
            'prepaid' => $appointmentType->prepaid,
            'isModifiable' => $appointmentType->isModifiable == null ? true : $appointmentType->isModifiable,
            'isActive' => $appointmentType->isActive,
            'bookOnline' => $appointmentType->bookOnline,
            'isDefault' => $appointmentType->isDefault,
            'isAtHome' => $appointmentType->isAtHome,
        ];
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/appointments",
     *   summary="list only activated appointementtype for users and parents",
     *   tags={"Settings"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function list(Request $request)
    {

        $user = Auth::user();
        $data = array();
        if ($user->isDoctor) {
            $data = AppointmentType::where('isActive', true)->where('doctor_id', '=', $user->id)->get();
        } else {
            if ($user->parents) {
                foreach ($user->parents as $parent) {
                    $parents[] = $parent->id;
                }
                $data = AppointmentType::where('isActive', true)->whereIn('doctor_id', $parents)->get();
                if ($data) {
                    foreach ($data as $type) {
                        $type['name'] = $type->name . " - " . $type->doctor->first_name . " " . $type->doctor->last_name;
                    }
                }
            }
        }
        return ResponseBuilder::asSuccess()->withData($data)->build();


    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/config/appointments/types",
     *   summary="Add Type Agenda",
     *   tags={"Type", "Settings"},
     *
     *  @OA\RequestBody(
     *         required=true,
     *         description="Type Agenda object",
     *         @OA\JsonContent(ref="#/components/schemas/AppointmentTypeRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $rules = [
            'name' => 'required|string',
            'color' => 'string',
            'price' => 'nullable|numeric',
            'duration' => 'integer|min:1|max:120',
            'isRemote' => 'boolean',
            'isAtHome' => 'boolean',
            'isControle' => 'boolean',
            'prepaid' => 'boolean',
            'doctor_id' => 'string|exists:users,id'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if ($user->isDoctor) {
            $request['doctor_id'] = $user->id;
        }

        $appointmentType = AppointmentType::create($request->all());

        if ($appointmentType) {
            return ResponseBuilder::success($this->toArray($appointmentType->fresh()));
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/config/appointments/types/{id}",
     *   summary="Update Agenda Types",
     *   tags={"Type", "Settings"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointment type id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Type Agenda object",
     *         @OA\JsonContent(ref="#/components/schemas/AppointmentTypeRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function update($id, Request $request)
    {
        $user = Auth::user();
        $rules = [
            'name' => 'string',
            'color' => 'string',
            'price' => 'nullable|numeric',
            'duration' => 'integer|min:1|max:120',
            'isRemote' => 'boolean',
            'isAtHome' => 'boolean',
            'isControle' => 'boolean',
            'prepaid' => 'boolean',
            'isActive' => 'boolean',
            'doctor_id' => 'string|exists:users,id'
        ];

        if ($request->has('birth_date')) {
            $rules['birth_date'] = 'nullable|date|date_format:Y-m-d';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if ($user->isDoctor) {
            $request['doctor_id'] = $user->id;
        }

        $appointmentType = AppointmentType::find($id);
        if ($appointmentType) {
            $appointmentType->update($request->all());
            $appointmentType->save();
            return ResponseBuilder::success($this->toArray($appointmentType));
        } else {
            return ResponseBuilder::asError(404)->withMessage('appointmentType not found or can not be modified')->build();
        }
    }

    /**
     *
     * @OA\Delete(
     *   path="/api/tenant/config/appointments/types/{id}",
     *   summary="Delete Appointment Type",
     *   tags={"Type", "Settings"},
     *
     *    @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="appointmentType id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function destroy($id, Request $request)
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('You are not a doctor!')->build();
        }

        $appointmentType = AppointmentType::find($id);
        if ($appointmentType && !$appointmentType->bookOnline) {
            $appointmentType->delete();
            return ResponseBuilder::success();
        } else {
            return ResponseBuilder::asError(422)->withMessage('Appointment not found')->build();
        }
    }
}
