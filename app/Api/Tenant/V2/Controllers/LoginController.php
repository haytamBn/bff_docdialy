<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Api\Tenant\V2\Requests\LoginRequest;
use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\TenantAdminLastLogin;
use App\User;
use Auth;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Spatie\Permission\Models\Permission;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\JWTAuth;


/**
 * Class UserController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Auth",
 *     description="API Endpoints of Authentification"
 * )
 */
class LoginController extends Controller
{
    /**
     * Log the user in
     * @param LoginRequest $request
     * @param JWTAuth $JWTAuth
     * @return \Symfony\Component\HttpFoundation\Response
     * @property string $password
     *
     * @OA\Schema(
     *     schema="LoginRequest",
     *     type="object",
     *     title="LoginRequest",
     *     required={"email", "password"},
     *     properties={
     *         @OA\Property(property="email", type="string"),
     *         @OA\Property(property="password", type="string"),
     *     }
     * )
     * @OA\Schema(
     *     schema="LoginResponse",
     *     type="object",
     *     title="LoginResponse",
     *     properties={
     *         @OA\Property(property="success", type="boolean"),
     *         @OA\Property(property="code", type="integer"),
     *         @OA\Property(property="locale", type="string"),
     *         @OA\Property(property="message", type="string"),
     *         @OA\Property(property="data", type="object", properties={
     *             @OA\Property(property="status", type="string"),
     *             @OA\Property(property="token", type="string"),
     *             @OA\Property(property="modules", type="object" , properties={
     *             @OA\Property(property="users", type="boolean"),
     *             @OA\Property(property="patients", type="boolean"),
     *             @OA\Property(property="agneda", type="boolean"),
     *             @OA\Property(property="subscriptions", type="boolean"),
     *             @OA\Property(property="invoices", type="boolean")
     *              }),
     *             @OA\Property(property="expires_in", type="integer")
     *         }),
     *
     *     }
     * )
     * @OA\Post(
     *   path="/api/tenant/auth/login",
     *   summary="Log the user in",
     *   description="To do the login and get your access token",
     *   tags={"Auth"},
     *   @OA\RequestBody(
     *         required=true,
     *         description="Login object",
     *         @OA\JsonContent(ref="#/components/schemas/LoginRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation",
     *         @OA\JsonContent(ref="#/components/schemas/LoginResponse"),
     *   ),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     *
     * )
     *
     * @property string $email
     */
    public function login(Request $request, JWTAuth $JWTAuth)
    {
        $credentials = $request->only(['email', 'password']);

        $rules = [
            'email' => 'required|email',
            'password' => 'required'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        if (isset($credentials['email'])) {
            $credentials['email'] = strtolower($credentials['email']);
        }
        try {
            $token = Auth::guard()->attempt($credentials);

            if (!$token) {
                return ResponseBuilder::error(403);
            }

        } catch (JWTException $e) {
            return ResponseBuilder::error(500);

        }
        $user = Auth::user();
        $tenantID = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

        $this->findOrCreateUserInChatDB($user, $tenantID);

        $user->update(['last_login_at' => now()]);

        if ($user->hasRole('ADMIN')) {
            try {
                TenantAdminLastLogin::updateOrCreate(
                    [
                        'tenant_id' => $tenantID,
                        'admin_email' => $user->email,
                    ],
                    [
                        'cabinet_name' => $cabinet->name ?? null,
                        'admin_first_name' => $user->first_name ?? null,
                        'admin_last_name' => $user->last_name ?? null,
                        'last_login_at' => now(),
                    ]
                );
            } catch (\Exception $e) {
                Log::error('Failed to sync tenant admin last login to central: ' . $e->getMessage(), ['exception' => $e]);
            }
        }

        if (!$user->hasRole('ADMIN')) {
            if (!$user->active) {
                return ResponseBuilder::asError(403)->withMessage('user_is_inactive')->build();
            }

            //check user activation
            $startDate = Carbon::createFromFormat('Y-m-d', $user->active_from);
            $endDate = Carbon::createFromFormat('Y-m-d', $user->active_to);
            $checkDate = Carbon::now()->between($startDate, $endDate);
            if (!$checkDate) {
                return ResponseBuilder::asError(403)->withMessage('user_activation_expired')->build();

            }
            //check user daily access
            $starttime = Carbon::createFromFormat('H:i:s', $user->access_from);
            $endtime = Carbon::createFromFormat('H:i:s', $user->access_to);
            $timezone = env('APP_TIMEZONE') ? env('APP_TIMEZONE') : '1';
            $checkTime = Carbon::now()->addHours($timezone)->between($starttime, $endtime);
            if (!$checkTime) {
                return ResponseBuilder::asError(403)->withMessage('user_out_of_daily_access')->build();
            }
        }


        $userRole = $user->roles->all();
        $module = [
            'users' => false,
            'patients' => false,
            'agenda' => false,
            'subscriptions' => false,
            'invoices' => false,
            'settings' => false,
            'roles' => false,
            'dashboard' => false

        ];

        $is_local_or_dev = App::environment(['local', 'dev']);

        foreach ($userRole as $role) {
            $rolePermissions = Permission::join("role_has_permissions", "role_has_permissions.permission_id", "=", "permissions.id")
                ->where("role_has_permissions.role_id", $role->id)
                ->select('permissions.module')
                ->groupBy('permissions.module')
                ->get();
            if ($rolePermissions) {
                foreach ($rolePermissions as $permission) {

                    switch ($permission->module) {
                        case 'dashboard':
                            $module['dashboard'] = $cabinet->has_full_application_access;
                            break;
                        case 'users':
                            $module['users'] = true;
                            break;
                        case 'patients':
                            $module['patients-beta'] = true;
                            if ($is_local_or_dev) {
                                $module['patients'] = true;
                            } else {
                                $module['patients'] = false;
                            }
                            break;
                        case 'agenda':
                            $module['agenda-beta'] = true;
                            $module['agenda'] = true;
                            break;
                        case 'subscriptions':
                            $module['subscriptions'] = true;
                            break;
                        case 'invoices':
                            $module['invoices'] = true;
                            break;
                        case 'settings':
                            $module['settings'] = true;
                            break;
                        case 'roles':
                            $module['roles'] = true;
                            break;
                    }
                }
            }
        }
        $data = [
            'status' => 'ok',
            'token' => $token,
            'modules' => $module,
            'isDoctor' => $user->isDoctor,
            'has_full_application_access' => $cabinet->has_full_application_access,
            'subscription_activated' => check_subscription_offer(),
            'details_subscription_users' => consumption_users(),
            'expires_in' => Auth::guard()->factory()->getTTL() * 60
        ];
        return ResponseBuilder::success($data);

    }

    public function findOrCreateUserInChatDB(User $user, $tenant_id): void
    {
        try {

            $chat_db_connection = DB::connection('chatServer');
            $timestamp = Carbon::now();

            $chat_db_user = $chat_db_connection->table('users')
                ->where('user_id', $user->id)->first();

            if (!$chat_db_user) {
                $chat_db_connection->table('users')->insertGetId([
                    'tenant_id' => $tenant_id,
                    'user_id' => $user->id,
                    'tenant_token' => $tenant_id . '_user_' . $user->id,
                    'first_name' => $user->first_name ?? null,
                    'last_name' => $user->last_name ?? null,
                    'email' => $user->email ?? null,
                    'password' => Str::random(16),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Error interacting with chat server database: " . $e->getMessage());
            // Handle the error as needed (e.g., rethrow, return, etc.)
            return;
        }
    }
}
