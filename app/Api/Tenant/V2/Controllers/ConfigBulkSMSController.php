<?php

namespace App\Api\Tenant\V2\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\SendBulkSMSJob;
use App\Models\Central\Cabinet;
use App\Models\Central\ScheduledSMS;
use App\Models\Central\Subscription;
use App\Models\Central\SubscriptionPack;
use App\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Auth;

class ConfigBulkSMSController extends Controller
{
    /**
     * Create a new CareActController instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:setting-list|setting-create|setting-edit|setting-delete', ['only' => ['list', 'getSmsLanguages', 'getSmsTimeConfig', 'store']]);
        $this->middleware('permission:setting-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:setting-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:setting-delete', ['only' => ['destroy']]);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/statistics",
     *   tags={"CONFIG_BULK_SMS"},
     *   summary="Get config bulk sms statistics",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function statistics(): \Symfony\Component\HttpFoundation\Response
    {
        $now = Carbon::now();
        $tenantID = tenancy()->getTenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantID);
        $subscription = Subscription::firstWhere(['cabinet_id' => $cabinet->id, 'isActive' => 1]);

        $patients = Patient::where('archived', false)
            ->selectRaw('civility, count(*) as count')
            ->groupBy('civility')
            ->get();

        $female_patients = $patients->where('civility', 'female')->sum('count');
        $male_patients = $patients->where('civility', 'male')->sum('count');

        $data = [
            'nbr_sms' => [
                'count' => 0,
                'limit' => 0
            ],
        ];

        if ($subscription) {
            $offer = $subscription->offer;
            if ($subscription->start_date < $now->timestamp && $subscription->end_date > $now->timestamp) {
                $data = [
                    'nbr_sms' => [
                        'count' => $subscription->nbr_sms,
                        'limit' => $offer->nbr_sms
                    ],
                ];
            }
        }

        $subscriptionPacks = SubscriptionPack::where(['isActive' => 1, 'cabinet_id' => $cabinet->id])->get();

        foreach ($subscriptionPacks as $subscriptionPack) {
            if ($subscriptionPack->pack->packObject->object === 'SMS') {
                $data['nbr_sms']['count'] += $subscriptionPack->pack_limit;
                $data['nbr_sms']['limit'] += $subscriptionPack->pack->pack_limit;
            }
        }

        $stats = [
            'patients' => [
                'males' => $male_patients,
                'females' => $female_patients,
                'total' => $male_patients + $female_patients,
            ],
            'sms' => [
                'used' => count($data) > 0 ? $data['nbr_sms']['count'] : 0,
                'left' => count($data) > 0 ? $data['nbr_sms']['limit'] - $data['nbr_sms']['count']: 0,
                'total' => count($data) > 0 ? $data['nbr_sms']['limit'] : 0,
            ],
        ];

        return ResponseBuilder::success($stats);
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/patients",
     *   tags={"CONFIG_BULK_SMS"},
     *   summary="Get config bulk sms patients",
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function patientsList(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $isArchived = $request->get('isArchived', false);
        $offset = $request->query('offset', 10);
        $page = $request->query('page', 1);
        $order_by = $request->query('order_by', 'mobile');
        $order = $request->query('order', 'asc');
        $patients = Patient::where('archived', $isArchived);

        if ($request->has('keyword')) {
            $patients = $patients->where(
                DB::raw("CONCAT(first_name, ' ', last_name, ' ', mobile)"),
                'ILIKE',
                "%" . $request->keyword . "%"
            );
        }

        if ($request->has('civility') && $request->filled('civility')) {
            $patients = $patients->where('civility', $request->civility);
        }

        $listPatients = $patients->orderBy($order_by, $order)->paginate($offset, ['*'], 'page', $page);
        foreach ($listPatients as $key => $patient){
            $listPatients[$key] = $this->patientToArray($patient);
        }
        $data = array_merge($listPatients->toArray(), ['order_by' => $order_by, 'order' => $order]);

        return ResponseBuilder::asSuccess()->withData($data)->build();
    }
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function patientToArray(Patient $patient)
    {
        return [
            'id' => $patient->id,
            'first_name' => $patient->first_name,
            'last_name' => $patient->last_name,
            'civility' => $patient->civility,
            'mobile' => $patient->mobile,
            'email' => $patient->email,
            'adress' => $patient->address,

        ];
    }

    /**
     *
     * @OA\Post(
     *   path="/api/tenant/config/bulksms",
     *   summary="send bulk sms.",
     *   tags={"CONFIG_BULK_SMS"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     * @param Request $request
     */
    public function sendBulkSMS(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $rules = [
            'date' => 'required|numeric',
            'phones' => 'required|array',
            'message' => 'required|string',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }
        $tenantId = tenant('id');
        $cabinet = Cabinet::firstWhere('tenant_id', $tenantId);
        $phones =implode(',', $request->phones);
        $message = $request->message;
        $now = Carbon::now()->startOfDay();
        $startRDV = Carbon::createFromTimestamp($request->date)->startOfDay();
        if($startRDV->gt($now)){
            $scheduledSMS=new ScheduledSMS();
            $scheduledSMS->tenant_id = tenant('id');
            $scheduledSMS->mobile = $phones;
            $scheduledSMS->first_name_doctor = $cabinet->name;
            $scheduledSMS->formatted_message = $message;
            $scheduledSMS->scheduled_date_timestamp = $request->date;
            $scheduledSMS->scheduled_date = $startRDV->subDay();
            $scheduledSMS->save();
            return ResponseBuilder::asSuccess()->withMessage("data_saved")->build();
        }

        SendBulkSMSJob::dispatch($phones,$message,$tenantId);
        return ResponseBuilder::asSuccess()->withMessage("sms_sended")->build();

    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/sms-languages",
     *   summary="This API allows you to view SMS languages for connected doctor",
     *   tags={"SMS"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function getSmsLanguages(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $data = [
            'ar' => $user->is_sms_ar ?? false,
            'fr' => $user->is_sms_fr ?? false
        ];

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/config/sms-languages",
     *   summary="Update SMS languages for connected doctor",
     *   tags={"SMS"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function updateSmsLanguages(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user = Auth::user();
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $rules = [
            'ar' => 'required|boolean',
            'fr' => 'required|boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $user->is_sms_ar = $request->ar;
        $user->is_sms_fr = $request->fr;
        $user->save();

        return ResponseBuilder::asSuccess(200)->withMessage('success')->build();
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/config/sms-time",
     *   summary="This API allows you to view SMS time configuration for the connected doctor",
     *   tags={"SMS"},
     *
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     * )
     */
    public function getSmsTimeConfig(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user = Auth::user();
        
        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $data = [
            'show_cancel_time' => $user->show_cancel_time ?? true,
            'show_reminder_time' => $user->show_reminder_time ?? true,
        ];

        return ResponseBuilder::asSuccess(200)->withData($data)->build();
    }

    /**
     *
     * @OA\Put(
     *   path="/api/tenant/config/sms-time",
     *   summary="Update SMS time configuration for the connected doctor",
     *   tags={"SMS"},
     *
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"show_cancel_time", "show_reminder_time"},
     *       @OA\Property(property="show_cancel_time", type="boolean", example=true),
     *       @OA\Property(property="show_reminder_time", type="boolean", example=true)
     *     )
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=422, description="Validation error"),
     *   security={{"bearerAuth":{}}}
     * )
     */
    public function updateSmsTimeConfig(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user = Auth::user();

        if (!$user->isDoctor) {
            return ResponseBuilder::asError(401)->withMessage('not_a_doctor')->build();
        }

        $rules = [
            'show_cancel_time' => 'required|boolean',
            'show_reminder_time' => 'required|boolean',
        ];

        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) {
            return ResponseBuilder::error(422, [], $v->errors()->messages());
        }

        $user->show_cancel_time = $request->show_cancel_time;
        $user->show_reminder_time = $request->show_reminder_time;
        $user->save();

        return ResponseBuilder::asSuccess(200)->withMessage('success')->build();
    }

}
