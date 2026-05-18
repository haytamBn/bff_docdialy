<?php

namespace App\Api\Central\V2\Controllers;


use App\Api\Tenant\V2\Requests\UserStoreRequest;
use App\Http\Controllers\Controller;
use Auth;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;


/**
 * Class RoleController
 * @package App\Api\Central\V2\Controllers
 * @OA\Tag(
 *     name="BACKOFFICE",
 *     description="API Endpoints of BackOffice"
 * )
 */
class RoleController extends Controller
{


    /**
     * Display a listing of the resource.
     *
     */
    function __construct()
    {
        $this->middleware(['auth:central-api','jwt.auth'], []);
        $this->middleware('permission:role-list|role-create|role-edit|role-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:role-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:role-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:role-delete', ['only' => ['destroy']]);
    }


    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/roles",
     *   tags={"BACKOFFICE"},
     *   summary="Get BackOffice Roles",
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
        $roles = Role::orderBy('created_at', 'asc')
            ->get();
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
    public function toArray(Role $role):array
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
            'permissions' => ($permissions) ? $permissions : []
        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/roles",
     *   summary="Add BackOffice role",
     *   tags={"BACKOFFICE"},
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
            'permission' => 'required',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $role = Role::create(['name' => $request->input('name')]);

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
     *   path="/api/backoffice/roles/{id}",
     *   summary="Update role",
     *   tags={"BACKOFFICE"},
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
    public function update(Request $request,$id)
    {
        $rules = [
            'name' => 'required',
            'permission' => 'required',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $roleNotUpdated = DB::table("roles")->where('id', $id)->whereNotIn('name', ['MEDECIN', 'ADMIN', 'MEDECIN_REMPLACANT', 'ASSISTANTE'])->get();

        if ($roleNotUpdated->contains('id', $id) === false) {

            return ResponseBuilder::asError(400)->withMessage('Role Not updated')->build();
        }
        $role = Role::find($id);

        $role->name = $request->input('name');
        $role->save();


        if ($role) {
            $role->syncPermissions($request->input('permission'));
            return ResponseBuilder::success($this->toArray($role));
        } else {
            return ResponseBuilder::error(500);
        }

    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/permissions",
     *   summary="Get Permissions",
     *   tags={"BACKOFFICE"},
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
    public function getPermissions(Request $request)
    {
        $permissions = Permission::all()->toArray();
        return ResponseBuilder::success($permissions);
    }



    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/roles/{id}",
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
     */
    public function destroy($id)
    {

        $role = DB::table("roles")->where('id', $id)->whereNotIn('name', ['ADMIN'])->get();
        if ($role->contains('id', $id) === false) {

            return ResponseBuilder::asError(400)->withMessage('cant_delete_role_admin')->build();
        }
        try {
            DB::table("roles")->where('id', $id)->delete();
            return ResponseBuilder::asSuccess()->withMessage('role_deleted_successfully')->build();

        } catch (Exception $ex) {
            return ResponseBuilder::error(500);

        }

    }

}
