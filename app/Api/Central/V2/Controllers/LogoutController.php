<?php

namespace App\Api\Central\V2\Controllers;

use App\Http\Controllers\Controller;

class LogoutController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth:central-api', 'jwt.auth'], []);
    }

    /**
     * Log the user out (Invalidate the token)
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        auth('central-api')->logout();
        // Auth::guard('auth:central-api')->logout();

        return response()
            ->json(['message' => 'Successfully logged out']);
    }
}
