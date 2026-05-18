<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Http\Middleware\BaseMiddleware;

class MobileGuardMiddleware extends BaseMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        auth()->shouldUse('mobile-api');

        try {
            $user = auth()->user();
            if (!$user) {
                throw new Exception('user_not_found');
            }
        } catch (TokenInvalidException|TokenExpiredException $e) {
            return ResponseBuilder::asError(401)->withMessage('token_invalid')->build();
        } catch (Exception $e) {
            if ($e->getMessage() === 'user_not_found') {
                return ResponseBuilder::asError(401)->withMessage('user_not_found')->build();
            }
            return ResponseBuilder::asError(401)->withMessage('authorization_token_not_found')->build();
        }
        return $next($request);
    }
}
