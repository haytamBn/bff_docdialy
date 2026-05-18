<?php

namespace App\Api\Tenant\BETA\Controllers;

use App\Api\Tenant\V2\Controllers\NotificationController;
use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\Cgu;
use App\Models\Central\Speciality;
use App\Models\Central\SupportResponse;
use App\Notification;
use App\OnlineAppointment;
use App\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

/**
 * Class UserController
 * @package App\Api\Tenant\V2\Controllers
 * @OA\Tag(
 *     name="Users",
 *     description="API Endpoints of Users"
 * )
 */
class UserController extends Controller
{


    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
        $this->middleware('permission:user-list|user-create|user-edit|user-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:user-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:user-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:user-delete', ['only' => ['destroy']]);
    }

    /**
     * Get the authenticated User
     * @OA\Get(
     *   path="/api/tenant/beta/auth/me",
     *   summary="current user data",
     *   description="to get current user data",
     *   tags={"Auth"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function me(): \Symfony\Component\HttpFoundation\Response
    {
        $tenant_id = tenant('id');
        $user = auth()->user()->load(['roles.permissions', 'parents', 'specialities']);
        $cabinet = Cabinet::with('city.country')->where('tenant_id', $tenant_id)->first();
        $cgu = Cgu::where('active', true)->first();

        $is_local_or_dev = App::environment(['local', 'dev']);

        $module = [
            'users' => false,
            'patients' => false,
            'agenda' => false,
            'subscriptions' => false,
            'invoices' => false,
            'settings' => false,
            'roles' => false,
            'dashboard' => false,
        ];
        $notifications = [];

        $notifications['help'] = SupportResponse::with(['supportRequest'])
            ->whereHas('supportRequest', function ($query) use ($tenant_id, $user) {
                $query->where('tenant_id', $tenant_id)
                    ->where('tenant_doctor_id', $user->id);
            })->where('is_viewed_doctor', false)
            ->count();

        $online_appointments_counts = OnlineAppointment::where('status', 'pending')->count();

        foreach ($user->roles as $role) {
            foreach ($role->permissions->groupBy('module') as $moduleName => $permissions) {
                switch ($moduleName) {
                    case 'dashboard':
                        $module['dashboard'] = $cabinet->has_full_application_access;
                        break;
                    case 'users':
                        $module['users'] = true;
                        break;
                    case 'patients':
                        $module['patients-beta'] = true;
                        if ($is_local_or_dev) {
                            $module['patients'] = true;
                        } else {
                            $module['patients'] = false;
                        }
                        break;
                    case 'agenda':
                        $module['agenda-beta'] = true;
                        $module['agenda'] = true;
                        $module['appointments'] = true;
                        $notifications['appointments'] = $online_appointments_counts;
                        break;
                    case 'subscriptions':
                        $module['subscriptions'] = true;
                        break;
                    case 'invoices':
                        $module['invoices'] = true;
                        break;
                    case 'settings':
                        $module['settings'] = true;
                        break;
                    case 'roles':
                        $module['roles'] = true;
                        break;
                }
            }
        }
        $data = [
            'subscription_activated' => check_subscription_offer(),
            'details_subscription_users' => consumption_users(),
            'scope' => $module,
            'tenant_id' => $tenant_id,
            'user' => $this->toArray($user, $cabinet),
            'cabinet' => $this->cabinetToArray($cabinet),
            'cgu' => $cgu,
            'form' => $user->form ?? ($user->parents->isNotEmpty() ? $user->parents->first()->form : null),
            'notifications' => $notifications
        ];
        return ResponseBuilder::success($data);
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(User $user, Cabinet $cabinet = null): array
    {
        $roles = $user->roles->map(function ($role) {
            $permissions_module = [];
            foreach ($role->permissions as $permission) {
                $permissions_module[] = [
                    'id' => optional($permission)->id,
                    'name' => optional($permission)->name
                ];
            }
            return [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $permissions_module,
            ];
        });


        $parents = $user->parents->map(function ($parent) {
            return [
                'id' => $parent->id,
                'email' => $parent->email,
                'first_name' => $parent->first_name,
                'last_name' => $parent->last_name
            ];
        });

        $specialities_ids = [];
        $specialities = $user->specialities->map(function ($speciality) use ($cabinet, &$specialities_ids) {
            $speciality_query = Speciality::find($speciality->speciality_id);
            if ($speciality_query) {
                $speciality_id = (string) $speciality_query->id;
                $specialities_ids[] = $speciality_id;
                $lang = optional($cabinet)->apps_lang ?? 'en';
                return [
                    'id' => $speciality_id,
                    'name' => $lang === 'en' ? $speciality_query->name_en : $speciality_query->name_fr
                ];
            }
            return null;
        })->filter();

        $active_from_timestamp = $user->active_from ? Carbon::createFromFormat('Y-m-d',
            $user->active_from)->timestamp : null;
        $access_from_timestamp = $user->access_from ? Carbon::createFromFormat('H:i:s',
            $user->access_from)->timestamp : null;
        $active_to_timestamp = $user->active_to ? Carbon::createFromFormat('Y-m-d', $user->active_to)->timestamp : null;
        $access_to_timestamp = $user->access_to ? Carbon::createFromFormat('H:i:s', $user->access_to)->timestamp : null;
        return [
            'id' => $user->id,
            'email' => $user->email,
            'booking_email' => $user->booking_email,
            'booking_mobile' => $user->booking_mobile,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'professional_status' => $user->professional_status ?? 'doctor',
            'cin' => $user->cin,
            'inp' => $user->inp,
            'specialities' => $specialities ?? [],
            'specialities_ids' => $specialities_ids,
            'gender' => $user->gender,
            'birth_date' => $user->birth_date,
            'mobile' => $user->mobile,
            'landline' => $user->landline,
            'address' => $user->address,
            'avatar_path' => $user->avatar_path,
            'avatar_size' => $user->size,
            'avatar_download_link' => $user->avatar_path ? $user->getDownloadUrl(3600) : null,
            'status' => $user->status,
            'active_from' => $user->active_from,
            'active_to' => $user->active_to,
            'access_from' => $user->access_from,
            'access_to' => $user->access_to,
            'active_from_timestamp' => $active_from_timestamp,
            'active_to_timestamp' => $active_to_timestamp,
            'access_from_timestamp' => $access_from_timestamp,
            'access_to_timestamp' => $access_to_timestamp,
            'isDoctor' => $user->isDoctor,
            'form_id' => $user->from_id,
            'form_name' => $user->from_name,
            'form' => $user->form,
            'website' => $user->website,
            'active' => $user->active,
            'parents' => ($parents) ?: [],
            'roles' => $roles,
            'isAdmin' => $user->hasRole('ADMIN'),
            'position' => $user->position,
            'office_location' => $user->office_location

        ];
    }

    /**
     * Transform Cabinet ressource into an array.
     *
     * @return array
     */
    public function cabinetToArray(Cabinet $cabinet): array
    {
        $city = $cabinet->city;
        $country = $city->country ?? null;

        return [
            'id' => $cabinet->id,
            'email' => $cabinet->email,
            'name' => $cabinet->name,
            'mobile' => $cabinet->mobile,
            'address' => $cabinet->address,
            'website' => $cabinet->website,
            'domain' => $cabinet->domain,
            'apps_lang' => $cabinet->apps_lang,
            'fax' => $cabinet->fax,
            'landline' => $cabinet->landline,
            'cgu_date' => $cabinet->cgu_date,
            'city' => $city->name ?? null,
            'country' => $country->name ?? null,
            'city_id' => $cabinet->city_id,
            'language' => $country->language ?? null,
            'devise' => $country->currency ?? null,
            'devise_code' => $country->code ?? null,
            'has_full_application_access' => $cabinet->has_full_application_access,
        ];
    }

    public function meCached(): \Symfony\Component\HttpFoundation\Response
    {
        $user = auth()->user();
        $tenant_id = tenant('id');
        $environment = app()->environment();

        $cache_key = "{$environment}:me:{$user->id}";
        $cache_duration = 60 * 60 * 3;

        $tags = [
            "{$environment}:tenant:{$tenant_id}:user:{$user->id}",
            "{$environment}:tenant:{$tenant_id}:user:{$user->id}:me",
            "{$environment}:me",
        ];

        try {
            $data = Cache::tags($tags)
                ->remember($cache_key, $cache_duration, function () use ($tenant_id, $user) {
                    $user = $user->load(['roles.permissions', 'parents', 'specialities']);
                    $cabinet = Cabinet::with('city.country')->where('tenant_id', $tenant_id)->first();
                    $cgu = Cgu::where('active', true)->first();

                    $is_local_or_dev = App::environment(['local', 'dev']);

                    app(NotificationController::class)
                        ->purgeOrphanedCentralDocumentNotifications($user->id);

                    $module = [
                        'users' => false,
                        'patients' => false,
                        'agenda' => false,
                        'subscriptions' => false,
                        'invoices' => false,
                        'settings' => false,
                        'roles' => false,
                        'dashboard' => false,
                    ];
                    $notifications = [];

                    $notifications['help'] = SupportResponse::with(['supportRequest'])
                        ->whereHas('supportRequest', function ($query) use ($tenant_id, $user) {
                            $query->where('tenant_id', $tenant_id)
                                ->where('tenant_doctor_id', $user->id);
                        })->where('is_viewed_doctor', false)
                        ->count();

                    $online_appointments_counts = OnlineAppointment::where('status', 'pending')->count();

                    $bell_notifications = Notification::where('tenant_doctor_id', $user->id)
                        ->where(function ($q) {
                            $q->whereNull('scheduled_date')
                                ->orWhereDate('scheduled_date', '<=', today());
                        })
                        ->whereIn('type', ['document', 'vaccination'])
                        ->where('is_read', false);

                    $notifications['count_bell_notifications'] = $bell_notifications->count();
                    $new_bell_notification = $bell_notifications
                        ->where('created_at', '>=', now()->subHour())
                        ->orderBy('created_at',
                            'desc')->first();

                    $new_bell_batch_uuid_count = $new_bell_notification && $new_bell_notification->batch_uuid && $new_bell_notification->type === 'document'
                        ? Notification::where('batch_uuid', $new_bell_notification->batch_uuid)->count()
                        : 0;

                    $default_actions = [
                        'list' => false,
                        'create' => false,
                        'edit' => false,
                        'delete' => false,
                        'archive' => false,
                    ];

                    $permissions_by_module = [];

                    foreach ($user->roles as $role) {
                        foreach ($role->permissions->groupBy('module') as $moduleName => $permissions) {
                            switch ($moduleName) {
                                case 'dashboard':
                                    $module['dashboard'] = $cabinet->has_full_application_access;
                                    break;
                                case 'users':
                                    $module['users'] = true;
                                    break;
                                case 'patients':
                                    $module['patients-beta'] = true;
                                    if ($is_local_or_dev) {
                                        $module['patients'] = true;
                                    } else {
                                        $module['patients'] = false;
                                    }
                                    break;
                                case 'agenda':
                                    $module['agenda-beta'] = true;
                                    $module['agenda'] = true;
                                    $module['appointments'] = true;
                                    $notifications['appointments'] = $online_appointments_counts;
                                    break;
                                case 'subscriptions':
                                    $module['subscriptions'] = true;
                                    break;
                                case 'invoices':
                                    $module['invoices'] = true;
                                    break;
                                case 'settings':
                                    $module['settings'] = true;
                                    break;
                                case 'roles':
                                    $module['roles'] = true;
                                    break;
                            }

                            if (!isset($permissions_by_module[$moduleName])) {
                                $permissions_by_module[$moduleName] = $default_actions;
                            }
                            foreach ($permissions as $permission) {
                                if (array_key_exists($permission->label, $permissions_by_module[$moduleName])) {
                                    $permissions_by_module[$moduleName][$permission->label] = true;
                                }
                            }
                        }
                    }

                    return [
                        'subscription_activated' => check_subscription_offer(),
                        'details_subscription_users' => consumption_users(),
                        'scope' => $module,
                        'permissions' => $permissions_by_module,
                        'tenant_id' => $tenant_id,
                        'user' => $this->toArray($user, $cabinet),
                        'cabinet' => $this->cabinetToArray($cabinet),
                        'cgu' => $cgu,
                        'form' => $user->form ?? ($user->parents->isNotEmpty() ? $user->parents->first()->form : null),
                        'notifications' => $notifications,
                        'new_bell_notification' => $new_bell_notification ? array_merge(
                            $new_bell_notification->showToArray(), [
                            'documents_count' => $new_bell_batch_uuid_count
                        ]) : null,
                    ];
                });
        } catch (Exception $e) {
            Log::channel('cache')->warning('Redis server probably down : ' . $e->getMessage());
            $data = [];
        }

        return ResponseBuilder::success($data);
    }
}