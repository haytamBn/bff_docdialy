<?php

namespace App\Http\Middleware;

use Auth;
use Closure;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CheckBlacklist
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $user = Auth::user();

        if ($user) {
            $blacklist = $user->blacklist;
            if ($blacklist) {
                auth('mobile-api')->logout();
                auth('website-api')->logout();
                return ResponseBuilder::asError(403)->withMessage('user_blacklisted')->build();
            }
        }

        return $next($request);
    }
}
