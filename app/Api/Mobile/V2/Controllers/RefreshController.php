<?php

namespace App\Api\Mobile\V2\Controllers;

use App\Http\Controllers\Controller;
use Auth;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;

class RefreshController extends Controller
{
    /**
     * Refresh a token.
     *
     * @return Response
     */
    public function refresh(): Response
    {
        try {
            $token = Auth::guard('mobile-api')->refresh();
        } catch (JWTException $e) {
            return ResponseBuilder::error(500);
        }

        $data = [
            'status' => 'ok',
            'token' => $token,
            'expires_in' => Auth::guard('mobile-api')->factory()->getTTL() * 60,
        ];

        return ResponseBuilder::success($data);
    }
}
