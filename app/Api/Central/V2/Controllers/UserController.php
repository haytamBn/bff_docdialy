<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Central\Speciality;
use App\Models\Central\User;
use App\Notifications\RegisteredNotification;
use Auth;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
        $this->middleware('permission:user-list|user-create|user-edit|user-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:user-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:user-edit', ['only' => ['assignRoleToUser', 'update']]);
        $this->middleware('permission:user-delete', ['only' => ['destroy']]);
    }


    /**
     * Get the authenticated User
     * @OA\Get(
     *   path="/api/backoffice/me",
     *   summary="current user data",
     *   description="to get current user data",
     *   tags={"Auth"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return JsonResponse
     */
    public function me()
    {
        $user = Auth::guard('central-api')->user();
        $userRole = $user->roles->all();
        $module = [
            'accesses' => false,
            'cabinets' => false,
            'doctors' => false,
            'subscriptions' => false,
            'repositories' => false,
            'forms' => false,
            'votes' => false,
            'blog' => false,
            'payments' => false,
            'booking' => false,
            'helpcenter' => false,
            'onboarding' => false,
            'announcements' => false,
            'feedback' => false,
            'emergency' => false,
            'faq' => false,
            'cgu' => false,
            'recommendations' => false,
            'notification' => false,
        ];

        foreach ($userRole as $role) {
            $rolePermissions = Permission::join("role_has_permissions", "role_has_permissions.permission_id", "=",
                "permissions.id")
                ->where("role_has_permissions.role_id", $role->id)
                ->select('permissions.module')
                ->groupBy('permissions.module')
                ->get();
            if ($rolePermissions) {
                foreach ($rolePermissions as $permission) {

                    switch ($permission->module) {
                        case 'accesses':
                            $module['accesses'] = true;
                            break;
                        case 'repositories':
                            $module['repositories'] = true;
                            break;
                        case 'subscriptions':
                            $module['subscriptions'] = true;
                            break;
                        case 'cabinets':
                            $module['cabinets'] = true;
                            $module['doctors'] = true;
                            break;
                        case 'forms':
                            $module['forms'] = true;
                            break;
                        case 'votes':
                            $module['votes'] = true;
                            break;
                        case 'blog':
                            $module['blog'] = true;
                            break;
                        case 'invoices':
                            $module['payments'] = true;
                            break;
                        case 'booking':
                            $module['booking'] = true;
                            break;
                        case 'helpcenter':
                            $module['helpcenter'] = true;
                            break;
                        case 'onboarding':
                            $module['onboarding'] = true;
                            break;
                        case 'announcements':
                            $module['announcements'] = true;
                            break;
                        case 'feedback':
                            $module['feedback'] = true;
                            break;
                        case 'emergency':
                            $module['emergency'] = true;
                            break;
                        case 'faq':
                            $module['faq'] = true;
                            break;
                        case 'cgu':
                            $module['cgu'] = true;
                            break;
                        case 'recommendations':
                            $module['recommendations'] = true;
                            break;
                        case 'notification':
                            $module['notification'] = true;
                            break;
                    }
                }
            }
        }

        if ($user->hasRole('ADMIN')) {
            foreach ($module as $key => $value) {
                $module[$key] = true;
            }
        }
        $data = [
            'scope' => $module,
            'user' => $this->toArray(Auth::guard('central-api')->user())
        ];
        return ResponseBuilder::success($data);
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(User $user): array
    {
        $userRole = $user->roles->all();
        $permissions = [];
        $roles = [];

        foreach ($userRole as $role) {
            $rolePermissions = Permission::join("role_has_permissions", "role_has_permissions.permission_id", "=",
                "permissions.id")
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

            $roles[] = [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => ($permissions) ? $permissions : []
            ];
        }


        $parents = [];


        return [
            'id' => $user->id,
            'email' => $user->email,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'gender' => $user->gender,
            'mobile' => $user->mobile,
            'address' => $user->address,
            'status' => $user->status,
            'active' => $user->active,
            'isAdmin' => $user->hasRole('ADMIN'),
            'roles' => $roles

        ];
    }

    /**
     * Get list of users
     * @OA\Get(
     *   path="/api/backoffice/users",
     *   summary="list of  user",
     *   description="to get list of users",
     *   tags={"Users"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return JsonResponse
     */
    public function index()
    {

        try {
            $users = User::orderBy('id')->get();
            $data = [];
            foreach ($users as $user) {
                $data[] = $this->toArray($user);
            }
            return ResponseBuilder::success($data);
        } catch (Exception $e) {
            report($e);

            return ResponseBuilder::error(400);
        }
    }

    /**
     * Show user
     * @OA\Get(
     *   path="/api/backoffice/users/{id}",
     *   summary="show user",
     *   description="Show user",
     *   tags={"Users"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return JsonResponse
     */
    public function show($id)
    {
        $user = User::find($id);
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('patient not found')->build();
        }

        return ResponseBuilder::success($this->toArray($user));
    }

    /**
     * Get the Form assigned to User
     * @OA\Get(
     *   path="/api/backoffice/users/{id}/form",
     *   summary="get form assigned to the user",
     *   description="get the form assigned to user",
     *   tags={"Auth"},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return Response
     */
    public function form($id)
    {
        $user = User::find($id);
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('User not found')->build();
        }

        return ResponseBuilder::success($user->form);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/backoffice/specialities",
     *   summary="Get a list of all specialities",
     *   tags={"BACKOFFICE"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @param  Request  $request
     */
    public function listSpecialities(Request $request)
    {
        $lang = $request->header('lang', 'fr');
        $order_by = $lang === 'en' ? 'name_en' : 'name_fr';
        $specialities = Speciality::orderBy($order_by, 'asc');

        if ($request->has('keyword') && $request->filled('keyword')) {
            $specialities = $specialities->where(DB::raw('lower(' . $order_by . ')'), 'like',
                "%" . $request->keyword . "%");
        }

        $listSpecialities = [];
        foreach ($specialities->get() as $speciality) {
            $listSpecialities[] = $this->specialityToArray($speciality, $lang);
        }
        return ResponseBuilder::asSuccess()->withData($listSpecialities)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Speciality  $speciality
     * @return array
     */
    public function specialityToArray(Speciality $speciality, string $lang)
    {
        return [
            'id' => $speciality->id,
            'name' => $lang === 'en' ? $speciality->name_en : $speciality->name_fr,
        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/backoffice/users",
     *   summary="Add user",
     *   tags={"BACKOFFICE"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="User central object",
     *         @OA\JsonContent(ref="#/components/schemas/UserCentralRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function store(Request $request)
    {
        $rules = [
            'email' => 'required|email|unique:users,email',
            'roles' => 'required',
            'first_name' => 'required',
            'last_name' => 'required',
            'gender' => 'required|in:male,female',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $user = new User($request->all());

        $password = Str::random(8);
        $user->password = $password;
        if ($user->save()) {

            $user->assignRole($request->roles);

            $domains = env('ADMIN_URL');
            $user->notify(
                new RegisteredNotification($user->email, $password, $domains)
            );
            return ResponseBuilder::success($this->toArray($user));
        } else {
            return ResponseBuilder::error(500);
        }
    }

    /**
     * @OA\Put(
     *   path="/api/backoffice/users/{id}",
     *   summary="Update user",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     */
    public function update($id, Request $request)
    {
        $user = User::find($id);
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('user not found')->build();
        }

        if ($user->email !== $request->get('email', $user->email)) {
            if ($request->has('email')) {
                $rules['email'] = 'email|unique:users';
            }
        }

        $rules = [
            'last_name' => 'string',
            'first_name' => 'string',
            'email' => "email|unique:users,email,$id",
            'gender' => 'in:male,female'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $user->update($request->all());
        if ($user->save()) {
            if ($request->has('roles')) {
                $user->syncRoles($request->roles);
            }
            return ResponseBuilder::success($this->toArray($user));
        } else {
            return ResponseBuilder::asError(500)->withMessage('user not found')->build();
        }
    }


    /**
     * Remove the specified resource from storage.
     *  * @OA\Schema(
     *     schema="UserAssignRolesRequest",
     *     type="object",
     *     title="Assign roles to user Request",
     *     required={"roles"},
     *     properties={
     *         @OA\Property(property="roles", type="array",
     *          @OA\Items(
     *          ),
     *          description="Ids of roles",
     *          example="[1,2]"
     *          )
     *     }
     * )
     * @OA\Patch(
     *   path="/api/backoffice/users/assign/{id}",
     *   summary="Assign roles to user",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *   @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/UserAssignRolesRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     */
    public function assignRoleToUser($id, Request $request)
    {
        $rules = [
            'roles' => 'required'
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $user = User::find($id);
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('user not found')->build();
        } else {
            $user->syncRoles($request->roles);
            return ResponseBuilder::success($this->toArray($user));
        }
    }

    /**
     * Remove the specified resource from storage.
     * @OA\Delete(
     *   path="/api/backoffice/users/{id}",
     *   summary="delete user",
     *   tags={"BACKOFFICE"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="user id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     */
    public function destroy($id)
    {
        $user = User::find($id);
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('user not found')->build();
        }

        $connectedUser = Auth::guard('central-api')->user();

        if ($user->id == $connectedUser->id) {
            return ResponseBuilder::asError(404)->withMessage('user cannot make harakiri')->build();
        }

        $user->delete();
        return ResponseBuilder::asSuccess(404)->withMessage('User deleted successfully')->build();
    }


    /**
     * @OA\Patch(
     *   path="/api/tenant/users/{id}/activate",
     *   summary="Activate User",
     *   description="activated users can access the app.",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function activate($id, Request $request)
    {
        $user = User::find($id);
        if ($user) {
            if ($user->active) {
                return ResponseBuilder::asSuccess(200)->withMessage('user is already activated successfully')->build();
            } else {

                $user->toggleActivate(true);
                return ResponseBuilder::asSuccess(200)->withMessage('user has been activated successfully')->build();
            }
        } else {
            return ResponseBuilder::asError(404)->withMessage('user not found')->build();
        }
    }

    /**
     * @OA\Patch(
     *   path="/api/tenant/users/{id}/deactivate",
     *   summary="Deactivate User",
     *   description="deactivated users can not access the app.",
     *   tags={"BACKOFFICE"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function deactivate($id, Request $request)
    {
        $user = User::find($id);
        if ($user) {
            if ($user->active) {
                if ($user->hasRole('ADMIN')) {
                    return ResponseBuilder::asError(404)->withMessage('user_is_not_editibale')->build();
                }
                $user->toggleActivate(false);
                return ResponseBuilder::asSuccess(200)->withMessage('user has been deactivated successfully')->build();
            } else {
                return ResponseBuilder::asSuccess(200)->withMessage('user is already deactivated successfully')->build();
            }
        } else {
            return ResponseBuilder::asError(404)->withMessage('user not found')->build();
        }
    }


    /**
     * * @OA\Schema(
     *     schema="PermissionsModuleResponse",
     *     type="object",
     *     title="PermissionsModuleResponse",
     *     properties={
     *         @OA\Property(property="success", type="boolean"),
     *         @OA\Property(property="code", type="integer"),
     *         @OA\Property(property="locale", type="string"),
     *         @OA\Property(property="message", type="string"),
     *         @OA\Property(property="data", type="object",  properties={
     *             @OA\Property(property="list", type="boolean"),
     *             @OA\Property(property="edit", type="boolean"),
     *             @OA\Property(property="delete", type="boolean"),
     *             @OA\Property(property="create", type="boolean"),
     *             @OA\Property(property="archive", type="boolean")
     *              }),
     *     }
     * )
     * @OA\Get(
     *   path="/api/backoffice/permissions/{module}",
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
     * @param  String  $module
     */
    public function getPermissionsModule($module)
    {

        $user = Auth::user();
        $userRole = $user->roles->all();
        $permissionsModule = [
            'list' => false,
            'create' => false,
            'edit' => false,
            'delete' => false,
            'archive' => false,
        ];

        foreach ($userRole as $role) {
            $query = Permission::join("role_has_permissions", "role_has_permissions.permission_id", "=",
                "permissions.id");
            $query->where("role_has_permissions.role_id", $role->id);

            if ($module === 'role' || $module === "user") {
                $query->where('permissions.module', 'accesses')
                    ->where('permissions.name', 'like', $module . '%');
            } else {
                $query->where('permissions.module', $module);
            }
            $query->select('permissions.module', 'permissions.name', 'permissions.label')
                ->groupBy('permissions.name', 'permissions.module', 'permissions.label');

            $rolePermissions = $query->get();
            if ($rolePermissions) {
                foreach ($rolePermissions as $permission) {

                    switch ($permission->label) {
                        case 'list':
                            $permissionsModule['list'] = true;
                            break;
                        case 'create':
                            $permissionsModule['create'] = true;
                            break;
                        case 'delete':
                            $permissionsModule['delete'] = true;
                            break;
                        case 'edit':
                            $permissionsModule['edit'] = true;
                            break;
                        case 'archive':
                            $permissionsModule['archive'] = true;
                            break;
                    }
                }
            }
        }
        return ResponseBuilder::success($permissionsModule);
    }
}
