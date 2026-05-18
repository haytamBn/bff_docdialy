<?php

namespace App\Http\Middleware;

use Closure;
use GuzzleHttp\Client;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class RecaptchaMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if(env('APP_ENV') === 'local') {
            return $next($request);
        }
        $client = new Client();
        $response = $client->get('https://www.google.com/recaptcha/api/siteverify?secret='. env('CAPTCHA_SECRET_KEY') .'&response=' . $request->recaptcha);
        $resp = json_decode($response->getBody(), true);
        if ($resp['success']) {
            return $next($request);
        } else {
            return ResponseBuilder::asError(403)->withMessage('recaptcha_expired')->build();
        }
    }
}
