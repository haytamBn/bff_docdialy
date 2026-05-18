<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use Auth;
use Illuminate\Http\JsonResponse;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Tymon\JWTAuth\Exceptions\JWTException;

class RefreshController extends Controller
{
    /**
     * Refresh a token.
     * @OA\Post(
     *   path="/api/tenant/auth/refresh",
     *   summary="Refresh a token",
     *   description="To refresh an existent access token by getting a new one",
     *   tags={"Auth"},
     *   @OA\Response(response=200, description="successful operation",
     *         @OA\JsonContent(ref="#/components/schemas/LoginResponse"),
     *   ),
     *   @OA\Response(response=500, description="Validation errors"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     *
     * @return JsonResponse
     */
    public function refresh()
    {

        try {
            $token = Auth::guard()->refresh();
        } catch (JWTException $e) {
            return ResponseBuilder::error(500);
        }

        $data = [
            'status' => 'ok',
            'token' => $token,
            'subscription_activated' => check_subscription_offer(),
            'expires_in' => Auth::guard()->factory()->getTTL() * 60
        ];
        return ResponseBuilder::success($data);
    }
}
