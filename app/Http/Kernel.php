<?php

namespace App\Http;

use App\Http\Middleware\BackofficeGuard;
use App\Http\Middleware\CheckBlacklist;
use App\Http\Middleware\CheckCentralPatientStorageLimitMiddleware;
use App\Http\Middleware\CheckConsumptionPatients;
use App\Http\Middleware\CheckConsumptionStorage;
use App\Http\Middleware\CheckConsumptionTeleconsultation;
use App\Http\Middleware\CheckConsumptionUsers;
use App\Http\Middleware\CheckOfferSubscription;
use App\Http\Middleware\CheckUserActivation;
use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\JwtMiddleware;
use App\Http\Middleware\MobileGuardMiddleware;
use App\Http\Middleware\RecaptchaMiddleware;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\VerifyCsrfToken;
use App\Http\Middleware\WebsiteGuard;
use Barryvdh\Cors\HandleCors;
use Illuminate\Auth\Middleware\AuthenticateWithBasicAuth;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Middleware\CheckForMaintenanceMode;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Spatie\Permission\Middlewares\PermissionMiddleware;
use Spatie\Permission\Middlewares\RoleMiddleware;
use Stancl\Tenancy\Middleware\PreventAccessFromTenantDomains;
use Tymon\JWTAuth\Http\Middleware\Authenticate;
use Tymon\JWTAuth\Http\Middleware\RefreshToken;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array
     */
    protected $middleware = [
        CheckForMaintenanceMode::class,
        HandleCors::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array
     */
    protected $middlewareGroups = [
        'web' => [
            PreventAccessFromTenantDomains::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            VerifyCsrfToken::class,
            SubstituteBindings::class,
        ],

        'api' => [
            PreventAccessFromTenantDomains::class,

            'throttle:60,1',
            'bindings',
        ],
    ];

    /**
     * The application's route middleware.
     *
     * These middleware may be assigned to groups or used individually.
     *
     * @var array
     */
    protected $routeMiddleware = [
        'auth' => \Illuminate\Auth\Middleware\Authenticate::class,
        'auth.basic' => AuthenticateWithBasicAuth::class,
        'bindings' => SubstituteBindings::class,
        'can' => Authorize::class,
        'guest' => RedirectIfAuthenticated::class,
        'checkactivation' => CheckUserActivation::class,
        'checkOfferSubscription' => CheckOfferSubscription::class,
        'checkConsumptionPatients' => CheckConsumptionPatients::class,
        'checkConsumptionStorage' => CheckConsumptionStorage::class,
        'checkConsumptionTeleconsultation' => CheckConsumptionTeleconsultation::class,
        'checkConsumptionUsers' => CheckConsumptionUsers::class,
        'throttle' => ThrottleRequests::class,
        'jwt.verify' => JwtMiddleware::class,
        'jwt.auth' => Authenticate::class,
        'jwt.refresh' => RefreshToken::class,
        'role' => RoleMiddleware::class,
        'permission' => PermissionMiddleware::class,
        'website.guard' => WebsiteGuard::class,
        'backoffice.guard' => BackofficeGuard::class,
        'mobile.guard' => MobileGuardMiddleware::class,
        'recaptchaMiddleware' => RecaptchaMiddleware::class,
        'check.blacklist' => CheckBlacklist::class,
        'check.central_patient.storage' => CheckCentralPatientStorageLimitMiddleware::class,
    ];
}
