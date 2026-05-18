<?php

namespace App\Api\Tenant\V2\Controllers;

use App\AppointmentType;
use App\ConfigCustomCareAct;
use App\Http\Controllers\Controller;
use App\Models\Central\Cabinet;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralDoctorSpecialitie;
use App\Models\Central\Cgu;
use App\Models\Central\City;
use App\Models\Central\Country;
use App\Models\Central\Offer;
use App\Models\Central\Speciality;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\Models\Central\SupportResponse;
use App\Notifications\RegisteredNotification;
use App\OnlineAppointment;
use App\Services\ProfilePictureDocument\Create as CreateDocument;
use App\Services\ProfilePictureDocument\Destroy as DestroyDocument;
use App\User;
use App\UserSpecialities;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Spatie\Permission\Models\Permission;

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
     * Get the default apps language Cabinet
     * @OA\Get(
     *   path="/api/tenant/lang",
     *   summary="default lang",
     *   description="Get the default apps language Cabinet",
     *   tags={"Lang"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *
     * )
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getAppsLang()
    {
        $tenantID = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);
        $data = [
            'apps_lang' => $cabinet->apps_lang
        ];
        return ResponseBuilder::success($data);
    }

    /**
     * Get the authenticated User
     * @OA\Get(
     *   path="/api/tenant/auth/me",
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
    public function me()
    {
        $tenantID = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);
        $cgu = Cgu::firstWhere('active', true);

        $user = Auth::user();
        $userRole = $user->roles->all();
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
            ->whereHas('supportRequest', function ($query) use ($tenantID, $user) {
                $query->where('tenant_id', $tenantID)
                    ->where('tenant_doctor_id', $user->id);
            })->where('is_viewed_doctor', false)
            ->count();

        $is_local_or_dev = App::environment(['local', 'dev']);

        foreach ($userRole as $role) {
            $rolePermissions = Permission::join("role_has_permissions", "role_has_permissions.permission_id", "=",
                "permissions.id")
                ->where("role_has_permissions.role_id", $role->id)
                ->select('permissions.module')
                ->groupBy('permissions.module')
                ->get();
            if ($rolePermissions) {
                foreach ($rolePermissions as $permission) {

                    switch ($permission->module) {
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
                            $notifications['appointments'] = OnlineAppointment::where('status', 'pending')->count();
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
        }
        $data = [
            'subscription_activated' => check_subscription_offer(),
            'details_subscription_users' => consumption_users(),
            'scope' => $module,
            'tenant_id' => $tenantID,
            'user' => $this->toArray(Auth::user()),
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
    public function toArray(User $user)
    {
        $userRole = $user->roles->all();
        $permissions = [];
        $roles = [];

        foreach ($userRole as $role) {
            $rolePermissions = Permission::join("role_has_permissions", "role_has_permissions.permission_id", "=",
                "permissions.id")
                ->where("role_has_permissions.role_id", $role->id)
                ->get();
            if ($rolePermissions) {
                foreach ($rolePermissions as $permission) {
                    $permissions[] = [
                        'id' => $permission->id,
                        'name' => $permission->name,
                    ];
                }
            }

            $roles[] = [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => ($permissions) ? $permissions : []
            ];
        }


        $parents = [];

        if ($user->parents) {
            foreach ($user->parents as $parent) {
                $parents[] = [
                    'id' => $parent->id,
                    'email' => $parent->email,
                    'first_name' => $parent->first_name,
                    'last_name' => $parent->last_name
                ];
            }
        }
        $specialities = [];
        $specialities_ids = [];
        $tenantID = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

        $lang = $cabinet->apps_lang;
        if ($user->specialities) {
            foreach ($user->specialities as $speciality) {
                $s = Speciality::find($speciality->speciality_id);
                if ($s) {

                    $specialities[] = [
                        'id' => (string) $s->id,
                        'name' => $lang === 'en' ? $s->name_en : $s->name_fr,
                    ];
                    $specialities_ids[] = (string) $s->id;
                }
            }
        }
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
            'specialities' => $specialities ?: [],
            'specialities_ids' => $specialities_ids ?: [],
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
    public function cabinetToArray(Cabinet $cabinet)
    {
        $city = City::firstWhere('id', $cabinet->city_id);
        $country = Country::firstWhere('id', $city->country_id);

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
            'city' => $city->name,
            'country' => $country->name,
            'city_id' => $cabinet->city_id,
            'language' => $country->language,
            'devise' => $country->currency,
            'devise_code' => $country->code,
            'has_full_application_access' => $cabinet->has_full_application_access,
        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/users",
     *   summary="Add user",
     *   tags={"Users"},
     *  @OA\RequestBody(
     *         required=true,
     *         description="User object",
     *         @OA\JsonContent(ref="#/components/schemas/UserRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function store(Request $request)
    {
        $rules = [
            'email' => 'required|email|unique:users,email',
            'booking_email' => 'nullable|email|unique:users,booking_email',
            'booking_mobile' => 'nullable|string',
            'roles' => 'required',
            'first_name' => 'required',
            'specialities' => 'array',
            'last_name' => 'required',
            'cin' => 'min:5',
            'website' => 'nullable|string',
            'gender' => 'required|in:male,female',
            'active_from' => 'required|date|date_format:Y-m-d',
            'access_from' => 'required|date_format:H:i:s',
            'access_to' => 'required|date_format:H:i:s|after:access_from',
            'active_to' => 'required|date|date_format:Y-m-d|after:active_from',
        ];
        if ($request->has('birth_date')) {
            $rules['birth_date'] = 'nullable|date|date_format:Y-m-d';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withMessage("")->withData($v->errors()->messages())->build();
            //return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $user = new User($request->all());
        $password = Str::random(8);
        $user->password = $password;
        $specialities = $request->specialities;

        if ($user->save()) {

            $this->update_consumption(false);
            $domains = implode(", ", tenant()->domains);
            $user->notify(
                new RegisteredNotification($user->email, $password, $domains)
            );
            $user->assignRole($request->roles);
            $user->load('roles');
            if ($user->isDoctor) {
                addVaccinationsToUsers([$user->id]);
                $appointment_types = [
                    ['Consultation', '#8098EA', 1, 0, 0, 0, 0],
                    ['Contrôle', '#7DECA8', 1, 0, 0, 0, 1],
                    ['Réservation en ligne', '#CE6A6B', 1, 0, 0, 0, 0],
                    ['Booking A domicile', '#6DDA2C', 1, 1, 1, 0, 0],
                    ['Booking Consultation', '#BE2CDA', 1, 1, 0, 0, 0],
                    ['Booking Teleconsultation', '#2C88DA', 1, 1, 0, 1, 0],
                ];
                foreach ($specialities as $speciality_id) {
                    UserSpecialities::create([
                        'speciality_id' => $speciality_id,
                        'doctor_id' => $user->id,
                    ]);
                }
                $dispatcher = AppointmentType::getEventDispatcher();
                // Remove Dispatcher
                AppointmentType::unsetEventDispatcher();
                foreach ($appointment_types as $appointment_type) {
                    AppointmentType::create([
                        'name' => $appointment_type[0],
                        'color' => $appointment_type[1],
                        'isDefault' => $appointment_type[2],
                        'bookOnline' => $appointment_type[3],
                        'isAtHome' => $appointment_type[4],
                        'isRemote' => $appointment_type[5],
                        'isControle' => $appointment_type[6],
                        'isActive' => false,
                        'price' => 100,
                        'duration' => 30,
                        'doctor_id' => $user->id
                    ]);
                }
                AppointmentType::setEventDispatcher($dispatcher);
            }

            if ($request->has('parents')) {
                $parents = $request->parents;
                $user->assignParents($parents);
            }


            $user = User::find($user->id);
            return ResponseBuilder::success($this->toArray($user));
        }

        return ResponseBuilder::error(500);
    }

    /**
     * update comsumption users in subscription offer or packs
     * @return true
     */
    public function update_consumption($decrement = false)
    {
        $tenantID = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

        $current_timestamp = Carbon::now()->timestamp;

        $subscription = Subscription::firstWhere([
            ['isActive', 1],
            ['cabinet_id', $cabinet->id],
            ['start_date', '<', $current_timestamp],
            ['end_date', '>', $current_timestamp],
        ]);

        $offer = Offer::find($subscription->offer_id);


        if ($offer->nbr_users >= $subscription->nbr_users) {
            if ($decrement) {
                --$subscription->nbr_users;
            } else {
                ++$subscription->nbr_users;
            }

            $subscription->save();
        } else {
            $subscriptionPacks = SubscriptionPack::where([
                ['isActive', 1],
                ['cabinet_id', $cabinet->id],
            ])->orderBy('id')->get();
            foreach ($subscriptionPacks as $subscriptionPack) {
                if ($subscriptionPack->pack->packObject->object === 'USER') {

                    if ($subscriptionPack->pack_limit < $subscriptionPack->pack->pack_limit) {
                        if ($decrement) {
                            --$subscriptionPack->pack_limit;
                        } else {
                            ++$subscriptionPack->pack_limit;
                        }
                        $subscriptionPack->save();
                        return true;
                    }
                }
            }
        }
        return true;
    }

    /**
     * @OA\Patch (
     *   path="/api/tenant/users/changepassword/{id}",
     *   summary="Update password",
     *   tags={"Users"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function changePassword($id, Request $request)
    {

        $user = User::find($id);
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('user_not_found')->build();
        }
        $rules = [
            'password' => 'required',
            'new_password' => 'required',
            'new_confirm_password' => 'required|same:new_password',
        ];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withMessage("")->withData($v->errors()->messages())->build();
        }

        $password = $user->password;
        if (Hash::check($request->get('password'), $password)) {
            $user->password = $request->get('new_password');
        } else {
            return ResponseBuilder::asError(422)->withMessage('wrong_current_password')->build();
        }
        $user->save();
        return ResponseBuilder::success($this->toArray($user));
    }


    /**
     *
     * @OA\Patch(
     *   path="/api/tenant/users/assign/{id}",
     *   summary="Assign roles to user",
     *   tags={"Users"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *   @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/UserAssignRolesRequest")
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function assignRoleToUser($id, Request $request)
    {
        $rules = [
            'roles' => 'required'
        ];


        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }


        $user = User::find($id);
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('user not found')->build();
        }

        $user->syncRoles($request->roles);
        $user->load('roles');
        addVaccinationsToUsers([$user->id]);
        return ResponseBuilder::success($this->toArray($user));
    }


    /**
     * Get list of doctors
     * @OA\Get(
     *   path="/api/tenant/doctors",
     *   summary="list of doctors user",
     *   description="to get list of doctors",
     *   tags={"Users"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getDoctors()
    {

        try {
            $connected_user = auth()->user();
            if ($connected_user->hasRole('ADMIN')) {
                $users = User::where('active', true)->get();
            } else {
                $parents_ids = $connected_user->parents->where('active', true)->pluck('id')->toArray();
                $children_ids = $connected_user->childs->where('active', true)->pluck('id')->toArray();
                $doctor_ids = array_merge($parents_ids, $children_ids);
                $doctor_ids[] = $connected_user->id;

                $users = User::where('active', true)
                    ->whereIn('id', $doctor_ids)
                    ->get();
            }
            // $users = User::where('active', true)->get();
            $doctors = [];
            foreach ($users as $user) {
                if ($user->isDoctor) {
                    $doctors[] = [
                        'id' => $user->id,
                        'name' => $user->first_name . ' ' . $user->last_name,
                        'access_from' => $user->access_from,
                        'access_to' => $user->access_to,
                    ];
                }
            }
            return ResponseBuilder::success($doctors);
        } catch (Exception $e) {
            report($e);

            return ResponseBuilder::error(400);
        }
    }


    /**
     * Get list of users
     * @OA\Get(
     *   path="/api/tenant/users",
     *   summary="list of  user",
     *   description="to get list of users",
     *   tags={"Users"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function index()
    {

        try {
            $users = User::orderBy('created_at', 'desc')->get();
            $data = [];
            foreach ($users as $user) {
                $data[] = $this->toArray($user);
            }
            return ResponseBuilder::success($data);
        } catch (Exception $e) {
            report($e);

            return ResponseBuilder::error(400);
        }
    }


    /**
     * Show user
     * @OA\Get(
     *   path="/api/tenant/users/show/{id}",
     *   summary="show user",
     *   description="Show user",
     *   tags={"Users"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function show($id)
    {
        $user = User::find($id);
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('patient not found')->build();
        }

        return ResponseBuilder::success($this->toArray($user));
    }


    /**
     * Show user
     * @OA\Put(
     *   path="/api/tenant/users/activate/{id}",
     *   summary="Enable Disable user",
     *   description="enable disable  user",
     *   tags={"Users"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function activateUser($id, Request $request)
    {
        $user = User::find($id);
        if ($user) {
            if ($user->active) {
                $user->toggleActivate(false);
                // $this->update_consumption(true);
                return ResponseBuilder::asSuccess(200)->withMessage('user has been deactivated successfully')->build();
            } else {
                $user->toggleActivate(true);
                // $this->update_consumption(false);
                return ResponseBuilder::asSuccess(200)->withMessage('user has been activated successfully')->build();
            }
        } else {
            return ResponseBuilder::asError(404)->withMessage('user not found')->build();
        }
    }

    /**
     * Update Cabinet
     * @OA\Patch(
     *   path="/api/tenant/cabinet",
     *   summary="Update cabinet info",
     *   description="Update all cabinet info (except email & domain)",
     *   tags={"Cabinet"},
     *     @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="application/json",
     *             @OA\Schema(
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="website", type="string"),
     *                 @OA\Property(property="fax", type="string"),
     *                 @OA\Property(property="landline", type="string"),
     *                 @OA\Property(property="mobile", type="string"),
     *                 @OA\Property(property="address", type="string"),
     *             )
     *         )
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function updateCabinet(Request $request)
    {
        $tenantID = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('Cabinet not found for this user')->build();
        }

        $rules = [
            'name' => 'string',
            'website' => 'string',
            'fax' => 'string',
            'landline' => 'string',
            'mobile' => 'string',
            'address' => 'string'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $cabinet->update($request->only(['name', 'website', 'fax', 'landline', 'mobile', 'address']));

        return ResponseBuilder::asSuccess(200)->withMessage('Cabinet updated successfully')->withData($this->cabinetToArray($cabinet))->build();
    }

    /**
     * @OA\Put(
     *   path="/api/tenant/users/{id}",
     *   summary="Update user",
     *   tags={"Users"},
     *   @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User id"
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  int  $id
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function update($id, Request $request)
    {

        $user = User::find($id);
        if (!$user) {
            return ResponseBuilder::asError(404)->withMessage('user not found')->build();
        }


        $rules = [
            'email' => 'required|email|unique:users,email,' . $user->id,
            'booking_email' => 'nullable|email|unique:users,booking_email,' . $user->id,
            'booking_mobile' => 'nullable|string',
            'cin' => 'min:5',
            'active_from' => 'nullable|date|date_format:Y-m-d',
            'access_from' => 'nullable|date_format:H:i:s',
            'website' => 'nullable|string',
            'access_to' => 'nullable|date_format:H:i:s|after:access_from',
            'position' => 'nullable',
            'professional_status' => 'nullable|in:doctor,professor,center,none',
        ];

        if ($request->has('birth_date')) {
            $rules['birth_date'] = 'nullable|date|date_format:Y-m-d';
        }


        if ($request->has('gender')) {
            $rules['gender'] = 'in:male,female';
        }

        if ($request->has('form_id')) {
            $rules['form_id'] = 'numeric';
        }

        if ($request->has('form_name')) {
            $rules['form_name'] = 'string';
        }

        if ($request->has('form')) {
            $rules['form'] = 'string';
        }
        if ($request->has('specialities')) {
            $rules['specialities'] = 'array';
        }

        if ($request->has('active_from') && $request->get('active_from') != $request->get('active_to')) {
            $rules['active_to'] = 'nullable|date|date_format:Y-m-d|after:active_from';
        }

        if ($request->has('password')) {
            $rules['password'] = 'required';
            $rules['new_password'] = 'required';
            $rules['new_confirm_password'] = 'required|same:new_password';
        }

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::asError(422)->withMessage("")->withData($v->errors()->messages())->build();
        }

        if ($request->has('password')) {
            $password = $user->password;
            if (Hash::check($request->get('password'), $password)) {
                $user->password = $request->get('new_password');
            } else {
                return ResponseBuilder::asError(501)->withMessage('Mot de passe actuel eronné !')->build();
            }
        } else {
            $user->update($request->all());
        }

        if ($user->save()) {
            if ($request->has('parents')) {
                $parents = $request->parents;
                $user->assignParents($parents);
            }
            if ($request->has('roles')) {
                $user->syncRoles($request->roles);
                $user->load('roles');
                if ($user->isDoctor) {
                    addVaccinationsToUsers([$user->id]);
                } else {
                    removeVaccinationsToUsers([$user->id]);
                }
            }
            $central_doctor = CentralDoctor::where('tenant_doctor_id', $user->id)->first();

            if ($central_doctor) {
                $data = [
                    "name" => $request->last_name . " " . $request->first_name,
                    "phone" => $request->booking_mobile != "" ? $request->booking_mobile : $central_doctor->phone,
                    "address" => $request->address != "" ? $request->address : $central_doctor->address,
                    "email" => $request->email != "" ? $request->email : $central_doctor->email,
                    "booking_email" => $request->booking_email != "" ? $request->booking_email : $central_doctor->booking_email,
                    "position" => $request->position != "" ? $request->position : $central_doctor->position,
                    "office_location" => $request->office_location,
                ];
                $central_doctor->update($data);
            }

            if ($request->has('specialities')) {
                UserSpecialities::where('doctor_id', $user->id)->delete();
                ConfigCustomCareAct::where('doctor_id', $user->id)
                    ->where('source', 'central')
                    ->delete();
                if ($central_doctor) {
                    CentralDoctorSpecialitie::where('central_doctor_id', $central_doctor->id)->delete();
                }
                foreach ($request->specialities as $speciality_id) {
                    if (!IsNullOrEmptyString($speciality_id)) {
                        UserSpecialities::create([
                            'speciality_id' => $speciality_id,
                            'doctor_id' => $user->id,
                        ]);
                    }
                }
            }
            return ResponseBuilder::success($this->toArray($user));
        }

        return ResponseBuilder::asError(404)->withMessage('user not found')->build();
    }

    /**
     * Update CGU_Date Cabinet
     * @OA\Patch(
     *   path="/api/tenant/cabinet/cgu_date",
     *   summary="Update cabinet cgu_date",
     *   description="Update cgu_date cabinet info",
     *   tags={"Cabinet"},
     *     @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="application/json",
     *             @OA\Schema(
     *                 @OA\Property(property="cgu_date", type="integer"),
     *             )
     *         )
     *     ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function updateCabinetCguDate(Request $request)
    {
        $tenantID = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);
        if (!$cabinet) {
            return ResponseBuilder::asError(404)->withMessage('Cabinet not found for this user')->build();
        }

        $rules = [
            'cgu_date' => 'integer'
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $cabinet->update($request->only(['cgu_date']));

        return ResponseBuilder::asSuccess(200)->withMessage('Cabinet updated successfully')->withData($this->cabinetToArray($cabinet))->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/specialities",
     *   summary="Get a list of all specialities",
     *   tags={"TENANT"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param  Request  $request
     */
    public function listSpecialities(Request $request)
    {
        $tenantID = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);

        $lang = $cabinet->apps_lang;
        $order_by = $lang === 'en' ? 'name_en' : 'name_fr';
        $specialities = Speciality::orderBy($order_by, 'asc');

        if ($request->has('keyword') && $request->filled('keyword')) {
            $specialities = $specialities->where(DB::raw('lower(' . $order_by . ')'), 'like',
                "%" . $request->keyword . "%");
        }

        $listSpecialities = [];
        foreach ($specialities->get() as $speciality) {
            $listSpecialities[] = $this->specialityToArray($speciality, $lang);
        }
        return ResponseBuilder::asSuccess()->withData($listSpecialities)->build();
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Speciality  $speciality
     * @return array
     */
    public function specialityToArray(Speciality $speciality, string $lang)
    {
        return [
            'id' => $speciality->id,
            'name' => $lang === 'en' ? $speciality->name_en : $speciality->name_fr,
        ];
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param $user_id
     * @param  Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function storeAvatar($user_id, Request $request)
    {
        $rules = [
            'file' => 'required|mimes:png,jpeg,jpg',
            'file_name' => 'required',
            'size' => 'required|numeric|max:80000000', //10mb
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return ResponseBuilder::error(422, [], $validator->errors()->messages());
        }

        # destroy the old avatar
        $user = User::find($user_id);
        if ($user) {
            $avatar_path = $user->avatar_path;
            $avatar_size = $user->size;
            if ($avatar_path && $avatar_size) {
                $document_destroyer = new DestroyDocument($user_id, $avatar_path, $avatar_size, $request);
                $result = $document_destroyer->execute();
                $user->avatar_path = null;
                $user->size = null;
                $user->save();
            }
        }

        $avatar_creator = new CreateDocument($user_id, $request);
        $result = $avatar_creator->execute();

        if ($result['success']) {
            return ResponseBuilder::asSuccess(200)->withData(['data' => $result['data']['avatar_path']])->build();
        }
        return ResponseBuilder::asError(500)->withMessage($result['errors'])->build();

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param $user_id
     * @param  $id
     * @param  Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function destroyAvatar($user_id, Request $request)
    {
        $user = User::find($user_id);
        if ($user) {
            $avatar_path = $user->avatar_path;
            $avatar_size = $user->size;
            if ($avatar_path && $avatar_size) {
                $document_destroyer = new DestroyDocument($user_id, $avatar_path, $avatar_size, $request);
                $result = $document_destroyer->execute();
                $user->avatar_path = null;
                $user->size = null;
                $user->save();

                return ResponseBuilder::asSuccess(201)->build();
            }
            return ResponseBuilder::asError(404)->withMessage(
                "Document does not exist."
            );
        }
        return ResponseBuilder::asError(404)->withMessage('user not found')->build();
    }
}
