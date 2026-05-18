<?php

namespace App\Http\Middleware;


use Closure;
use Exception;
use Illuminate\Http\Request;
use JWTAuth;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Http\Middleware\BaseMiddleware;

class JwtMiddleware extends BaseMiddleware

{

    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @return mixed
     */

    public function handle($request, Closure $next)

    {

        try {

            $user = JWTAuth::parseToken()->authenticate();

            if (!$user) throw new Exception('User Not Found');

        } catch (Exception $e) {

            if ($e instanceof TokenInvalidException) {

                return ResponseBuilder::asError(401)->withMessage('Token Invalid')->build();


            } else if ($e instanceof TokenExpiredException) {

                return ResponseBuilder::asError(401)->withMessage('Token Expired')->build();


            } else {

                if ($e->getMessage() === 'User Not Found') {

                    return ResponseBuilder::asError(401)->withMessage('User Not Found')->build();

                }

                return ResponseBuilder::asError(401)->withMessage('Authorization Token not found')->build();


            }

        }

        return $next($request);

    }

}