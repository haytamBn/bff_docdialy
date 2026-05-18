<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Api\Tenant\V2\Requests\UserStoreRequest;
use App\Http\Controllers\Controller;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Spatie\Permission\Models\Permission;


/**
 * Class UserController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Roles",
 *     description="API Endpoints of Roles"
 * )
 */
class PermissionController extends Controller
{


    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:role-list|role-create|role-edit|role-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:role-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:role-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:role-delete', ['only' => ['destroy']]);
    }


    /**
     *
     * @OA\Get(
     *   path="/api/tenant/permissions",
     *   summary="Get Permissions",
     *   tags={"Roles"},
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
    public function index(Request $request)
    {
        $permissions = Permission::all()->toArray();
        return ResponseBuilder::success($permissions);


    }

    /**
     * @OA\Get(
     *   path="/api/tenant/permissions/{module}",
     *   summary="Get Permissions of a module",
     *   tags={"Roles"},
     *     @OA\Parameter(
     *         name="module",
     *         in="path",
     *         required=true,
     *         description="name of module (users,patients,agenda,subscriptions,invoices)"
     *     ),
     *   @OA\Response(response=200, description="successful operation",@OA\JsonContent(ref="#/components/schemas/PermissionsModuleResponse")),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function getPermissionsModule(Request $request,$module)
    {

        $user = Auth::user();
        $userRole = $user->roles->all();
        $permissionsModule=[
            'list'=>false,
            'create'=>false,
            'edit'=>false,
            'delete'=>false,
            'archive'=>false,
        ];

        foreach ($userRole as $role){
            $rolePermissions = Permission::join("role_has_permissions", "role_has_permissions.permission_id", "=", "permissions.id")
                ->where("role_has_permissions.role_id", $role->id)
                ->where('permissions.module',$module)
                ->select('permissions.module','permissions.name','permissions.label')
                ->groupBy('permissions.name','permissions.module','permissions.label')
                ->get();
            if ($rolePermissions) {
                foreach ($rolePermissions as $permission) {

                    switch ($permission->label){
                        case 'list':
                            $permissionsModule['list']=true;
                            break;
                        case 'create':
                            $permissionsModule['create']=true;
                            break;
                        case 'delete':
                            $permissionsModule['delete']=true;
                            break;
                        case 'edit':
                            $permissionsModule['edit']=true;
                            break;
                        case 'archive':
                            $permissionsModule['archive']=true;
                            break;
                    }
                }
            }
        }
        return ResponseBuilder::success($permissionsModule);

    }




}
