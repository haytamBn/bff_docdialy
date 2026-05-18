<?php

namespace App\Api\Central\V2\Controllers;
use App\Models\Central\Cabinet;
use App\User;
use App\UserSpecialities;
use App\Http\Controllers\Controller;
use App\Models\Central\SuperSpeciality;
use App\Models\Central\Speciality;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class SuperSpecialityController extends Controller
{
    /**
     * Create a new ExamController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:repositories-list|repositories-create|repositories-edit|repositories-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:repositories-create', ['only' => ['create', 'store', 'import']]);
        $this->middleware('permission:repositories-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:repositories-delete', ['only' => ['destroy']]);
    }


    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */

    public function toArray(superSpeciality $super_speciality)
    {
        $s=Speciality::find($super_speciality->speciality_id);
        return [
            'id' => $super_speciality->id,
            'name_en' => $super_speciality->name_en,
            'name_fr' => $super_speciality->name_fr,
            'name_ar' => $super_speciality->name_ar,
            'speciality_id' => $super_speciality->speciality_id,
            'speciality_name' => $s?$s->name_fr:''
        ];
    }
    
    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/super-specialities",
     *   tags={"BACKOFFICE"},
     *   summary="Get super-specialities",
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
        $offset = $request->query('offset', 10);
        $order_by = $request->query('order_by', 'created_at');
        $order = $request->query('order', 'desc');
        $super_specialities = SuperSpeciality::orderBy($order_by, $order);

        if ($request->has('keyword')) {
            $super_specialities = $super_specialities->where(
                DB::raw("CONCAT(name_fr, ' ', name_en,' ', name_ar)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }
        if ($request->has('speciality_id') && $request->filled('speciality_id')) {
            $super_specialities = $super_specialities->where('speciality_id', $request->speciality_id);
       }

        $list_ss = $super_specialities->paginate($offset);
        foreach($list_ss as $key=>$s){
            $list_ss[$key]=$this->toArray($s);
        }
        $data = array_merge($list_ss->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/cabinets/{idCabinet}/super-specialities/{idUser}",
     *   tags={"BACKOFFICE"},
     *   summary="Get list super-specialities",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function listSuperSpeciality(Request $request, $cabinet_id, $user_id)
    {
        $cabinet = Cabinet::find($cabinet_id);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('cabinet_not_found')->build();
        }

        $tenant = \Tenancy::find($cabinet->tenant_id);
        if (!$tenant) {
            return ResponseBuilder::asError(404)->withMessage('tenant_not_found')->build();
        }
        
        $data = $tenant->run(function () use ($user_id, $cabinet) {
            $specialities_ids = UserSpecialities::where('doctor_id', $user_id)->pluck('speciality_id');
            $superspecialities = SuperSpeciality::whereIn('speciality_id', $specialities_ids)
                ->get();

            return ['data' => $superspecialities];
        });

        return ResponseBuilder::asSuccess()->withData($data['data'])->build();

    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/super-specialities",
     *   summary="Add super-specialities",
     *   tags={"BACKOFFICE"},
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
            'name_en' => 'required|string',
            'name_fr' => 'required|string',
            'name_ar' => 'required|string',
            'speciality_id' => 'required|integer|exists:specialities,id'
            
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $super_specialities = SuperSpeciality::where([
            ['name_en', $request->name_en],
            ['name_fr', $request->name_fr],
            ['name_ar', $request->name_ar],
            ['speciality_id', $request->speciality_id]
        ])->first();

        if ($super_specialities) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $super_specialities = new SuperSpeciality($request->all());

        $super_specialities->save();

        return ResponseBuilder::success($this->toArray($super_specialities));
    }


    /**
     * @OA\Patch(
     *   path="/api/backoffice/super-specialities/{id}",
     *   summary="Update super-specialities",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="speciality id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="speciality object",
     *         @OA\JsonContent(ref="#/components/schemas/SuperSpecialityRequest")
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
        $super_specialities = SuperSpeciality::find($id);
        if (!$super_specialities) return ResponseBuilder::asError(404)->withMessage('speciality_not_found')->build();

        $rules = [
            'speciality_id' => 'required|integer|exists:specialities,id',
            'name_ar' => 'string',
            'name_fr' => 'string',
            'name_en' => 'string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $newSpeciality = SuperSpeciality::where([
            ['name_en', $request->name_en],
            ['name_fr', $request->name_fr],
            ['name_ar', $request->name_ar],
            ['speciality_id', $request->code]
        ])->first();

        if ($newSpeciality) {
            return ResponseBuilder::asError(422)->withMessage('row_already_exists')->build();
        }
        $super_specialities->update($request->all());
        $super_specialities->save();

        return ResponseBuilder::success($this->toArray($super_specialities));
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/super-specialities/{id}",
     *   summary="delete super-specialities",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        $super_specialities = SuperSpeciality::find($id);
        if (!$super_specialities) {
            return ResponseBuilder::asError(404)->withMessage('super_specialities_not_found')->build();
        }

        if ($super_specialities->delete()) {
            return ResponseBuilder::asSuccess(200)->withMessage('super_specialities_deleted_successfully')->build();
        } else {
            return ResponseBuilder::asError(500)->withMessage('an_error_happened_while_deleting_the_super_specialities.')->build();
        }
    }
}
