<?php

namespace App\Api\Tenant\BETA\Controllers;

use App\Api\Tenant\V2\Requests\UserStoreRequest;
use App\Http\Controllers\Controller;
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
     *   path="/api/tenant/beta/permissions",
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
     *   path="/api/tenant/beta/permissions/modules",
     *   summary="Get Permissions of modules",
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
    public function getPermissionsModules(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user = auth()->user();
        $role_ids = $user->roles->pluck('id');
        $modules = array_filter(explode(',', $request->query('modules', '')));

        $permissions_by_module = collect($modules)->mapWithKeys(function ($module) {
            return [$module => [
                'list' => false,
                'create' => false,
                'edit' => false,
                'delete' => false,
                'archive' => false,
            ]];
        });

        $role_permissions = Permission::join('role_has_permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
            ->whereIn('role_has_permissions.role_id', $role_ids)
            ->whereIn('permissions.module', $modules)
            ->select('permissions.module', 'permissions.label')
            ->get();

        $permissions_by_module = $permissions_by_module->map(function ($permissions, $module) use ($role_permissions) {
            $permissions_by_module = $role_permissions->filter(function ($permission) use ($module) {
                return $permission->module === $module;
            });

            $permissions_by_module->each(function ($permission) use (&$permissions) {
                if (array_key_exists($permission->label, $permissions)) {
                    $permissions[$permission->label] = true;
                }
            });

            return $permissions;
        });

        return ResponseBuilder::success($permissions_by_module);
    }


}
