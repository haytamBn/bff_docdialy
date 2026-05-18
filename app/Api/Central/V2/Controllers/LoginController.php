<?php

namespace App\Api\Central\V2\Controllers;

use App\Api\Tenant\V2\Requests\LoginRequest;
use App\Http\Controllers\Controller;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\JWTAuth;

class LoginController extends Controller
{


    /**
     * Log the user in
     * @param  LoginRequest  $request
     * @param  JWTAuth  $JWTAuth
     * @return Response
     * @property string $password
     *
     *
     * @OA\Post(
     *   path="/api/backoffice/auth/login",
     *   summary="Log the user in",
     *   description="To do the login and get your access token",
     *   tags={"BACKOFFICE"},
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

        $rules = [
            'email' => 'required|email',
            'password' => 'required'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $credentials = $request->only(['email', 'password']);

        try {
            $token = Auth::guard('central-api')->attempt($credentials);

            if (!$token) {
                return ResponseBuilder::error(403);
            }
        } catch (JWTException $e) {
            return ResponseBuilder::error(500);
        }
        $user = Auth::guard('central-api')->user();

        if (!$user->active) {
            return ResponseBuilder::asError(403)->withMessage('user_is_inactive')->build();
        }

        $userRole = $user->roles->all();
        $module = [
            'accesses' => false,
            'cabinets' => false,
            'doctors' => false,
            'subscriptions' => false,
            'repositories' => false,
            'forms' => false,
            'votes' => false,
            'booking' => false,
            'blog' => false,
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
            'status' => 'ok',
            'token' => $token,
            'modules' => $module,
            'user' => [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email
            ],
            'expires_in' => Auth::guard('central-api')->factory()->getTTL() * 60
        ];

        return ResponseBuilder::success($data);
    }
}
