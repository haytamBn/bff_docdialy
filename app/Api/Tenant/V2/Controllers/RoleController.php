<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Api\Tenant\V2\Requests\UserStoreRequest;
use App\Http\Controllers\Controller;
use Auth;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;


/**
 * Class UserController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Roles",
 *     description="API Endpoints of Roles"
 * )
 */
class RoleController extends Controller
{


    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:role-list|role-create|role-edit|role-delete', ['only' => ['store']]);
        $this->middleware('permission:role-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:role-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:role-delete', ['only' => ['destroy']]);
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/roles",
     *   summary="Get Roles",
     *   tags={"Roles"},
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
        $roles = Role::whereNotIn('name', ['ADMIN'])->orderBy('created_at', 'asc')->get();
        /*if(Auth::user()->hasRole('ADMIN')){
            $roles = $roles->get();
        }else{
            $roles = $roles->whereNotIn('name',['ADMIN'])->get();
        }*/
        $data = [];
        foreach ($roles as $role) {
            $data[] = $this->toArray($role);
        }

        return ResponseBuilder::success($data);


    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Role $role)
    {

        $permissions = [];
        $rolePermissions = Permission::join("role_has_permissions", "role_has_permissions.permission_id", "=", "permissions.id")
            ->where("role_has_permissions.role_id", $role->id)
            ->get();
        if ($rolePermissions) {
            foreach ($rolePermissions as $permission) {
                $permissions[] = [
                    'id' => $permission->id,
                    'name' => $permission->name,
                ];
            }
        }
        return [
            'id' => $role->id,
            'name' => $role->name,
            'isDoctor' => $role->isDoctor,
            'permissions' => ($permissions) ? $permissions : []
        ];
    }

    /**
     *
     * @OA\Schema(
     *     schema="RoleRequest",
     *     type="object",
     *     title="Role Request",
     *     required={"name","permission"},
     *     properties={
     *         @OA\Property(property="name", type="string"),
     *         @OA\Property(property="isDoctor", type="boolean"),
     *         @OA\Property(property="permission", type="array",
     *          @OA\Items(),
     *          description="Ids of permission",
     *          example="[1,2]"
     *          ),
     *     }
     * )
     * @OA\Post(
     *   path="/api/tenant/roles",
     *   summary="Add role",
     *   tags={"Roles"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="Role object",
     *         @OA\JsonContent(ref="#/components/schemas/RoleRequest")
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
        $rules = [
            'name' => 'required|unique:roles,name',
            'isDoctor' => 'required|boolean',
            'permission' => 'required',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $role = Role::create(['name' => $request->input('name'), 'isDoctor' => $request->input('isDoctor')]);

        if ($role) {
            $role->syncPermissions($request->input('permission'));
            return ResponseBuilder::success($this->toArray($role));
        } else {
            return ResponseBuilder::error(500);
        }

    }

    /**
     *
     * @OA\Patch(
     *   path="/api/tenant/roles/{id}",
     *   summary="Update role",
     *   tags={"Roles"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="role id"
     *     ),
     *  @OA\RequestBody(
     *         required=true,
     *         description="Role object",
     *         @OA\JsonContent(ref="#/components/schemas/RoleRequest")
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
    public function update(Request $request, $id)
    {
        $rules = [
            'name' => 'string',
            'permission' => 'required',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $user = Auth::user();
        $role = Role::find($id);
        if (!$role) {
            return ResponseBuilder::asError(422)->withMessage('Role Not found')->build();
        }
        if ($role->name === 'ADMIN') {
            return ResponseBuilder::asError(404)->withMessage('Role Not updated')->build();
        }
        if (strtoupper($request->input('name')) === 'ADMIN') {
            return ResponseBuilder::asError(404)->withMessage('Role Not updated')->build();
        }
        $roleNotUpdated = DB::table("roles")->whereIn('name', ['MEDECIN', 'ADMIN', 'ASSISTANTE'])->get();
        if ($roleNotUpdated->contains('id', $role->id)) {
            if ($user->hasRole('ADMIN')) {
                if ($request->has('isDoctor')) {
                    $role->isDoctor = $request->input('isDoctor');
                    $role->save();
                }
                if ($request->has('permission')) {
                    $role->syncPermissions($request->input('permission'));
                }
                tenantCacheFlush('me', null, null, true);
                return ResponseBuilder::success($this->toArray($role));
            }

            return ResponseBuilder::asError(400)->withMessage('Role Not updated')->build();
        }

        if ($request->has('name')) {
            $role->name = $request->input('name');
            $role->save();
        }
        if ($request->has('isDoctor')) {
            $role->isDoctor = $request->input('isDoctor');
            $role->save();
        }
        if ($request->has('permission')) {
            $role->syncPermissions($request->input('permission'));
        }
        tenantCacheFlush('me', null, null, true);
        return ResponseBuilder::success($this->toArray($role));

    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/tenant/roles/{id}",
     *   summary="delete role",
     *   tags={"Roles"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="role id"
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
        /*
        $role = DB::table("roles")->where('id', $id)->whereNotIn('name', ['MEDECIN', 'ADMIN', 'MEDECIN_REMPLACANT', 'ASSISTANTE'])->get();
        if ($role->contains('id', $id) === false) {
            return ResponseBuilder::asError(400)->withMessage('Role Not deleted')->build();
        }
        */
        
        $role = Role::find($id);

        if (!$role) {
            return ResponseBuilder::asError(400)->withMessage('role_not_found')->build();
        }

        if ($role->name === 'ADMIN' || $role->name === 'MEDECIN' || $role->name === 'MEDECIN_REMPLACANT' || $role->name === 'ASSISTANTE') {
            return ResponseBuilder::asError(403)->withMessage('cannot_delete_role')->build();
        }

        if ($role->users()->exists()) {
            return ResponseBuilder::asError(403)->withMessage('role_in_use_by_users')->build();
        }

        try {
            $role->permissions()->detach();
            $role->delete();
            tenantCacheFlush('me', null, null, true);
            return ResponseBuilder::asSuccess()->withMessage('role_deleted_successfully')->build();

        } catch (Exception $ex) {
            return ResponseBuilder::error(500);

        }


    }
}
