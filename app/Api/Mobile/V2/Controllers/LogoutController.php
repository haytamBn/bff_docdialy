<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class LogoutController extends Controller
{
    /**
     * Logout
     * @OA\Post(
     *   path="/api/mobile/auth/logout",
     *   summary="Logout user",
     *   description="To log out the user by invalidating the passed token",
     *   tags={"MOBILE"},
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
     * @return Response
     */
    public function logout(): Response
    {
        auth('mobile-api')->logout();
        return ResponseBuilder::success();
    }
}
