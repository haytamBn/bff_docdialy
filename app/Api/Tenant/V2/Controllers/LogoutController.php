<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class LogoutController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('jwt.auth', []);
    }

    /**
     * Logout
     *
     * @OA\Schema(
     *     schema="LogoutResponse",
     *     type="object",
     *     title="LogoutResponse",
     *     properties={
     *         @OA\Property(property="success", type="boolean"),
     *         @OA\Property(property="code", type="integer"),
     *         @OA\Property(property="locale", type="string"),
     *         @OA\Property(property="message", type="string"),
     *         @OA\Property(property="data", type="object")
     *     }
     * )
     * @OA\Post(
     *   path="/api/tenant/auth/logout",
     *   summary="Logout user",
     *   description="To log out the user by invalidating the passed token",
     *   tags={"Auth"},
     *   @OA\Response(response=200, description="successful operation",
     *         @OA\JsonContent(ref="#/components/schemas/LogoutResponse"),
     *   ),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     *
     * @return JsonResponse
     */
    public function logout()
    {
        auth('api')->logout();
        tenantCacheFlush();
        
        // Auth::guard()->logout();

        return ResponseBuilder::success();
    }
}
