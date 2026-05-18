<?php

namespace App\Api\Website\V2\Controllers;

use App\Http\Controllers\Controller;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class LogoutController extends Controller
{


    /**
     * Logout
     * @OA\Post(
     *   path="/api/Website/auth/logout",
     *   summary="Logout user",
     *   description="To log out the user by invalidating the passed token",
     *   tags={"Website"},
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
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function logout()
    {
        auth('website-api')->logout();
        return ResponseBuilder::success();
    }
}
